<?php

namespace App\Http\Controllers\Member;

use App\Enums\LoyaltyTransactionType;
use App\Http\Controllers\Concerns\RendersMemberTab;
use App\Http\Controllers\Controller;
use App\Models\LoyaltyTransaction;
use App\Services\LoyaltyPointService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PointController extends Controller
{
    use RendersMemberTab;

    public function __construct(
        private readonly LoyaltyPointService $loyaltyService,
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $user = $request->user();

        $filter = $request->query('filter', 'all');
        if (! in_array($filter, ['all', 'in', 'out'], true)) {
            $filter = 'all';
        }

        $baseQuery = LoyaltyTransaction::where('user_id', $user->id);

        $filterCounts = [
            'all' => (clone $baseQuery)->count(),
            'in' => (clone $baseQuery)->where('points', '>', 0)->count(),
            'out' => (clone $baseQuery)->where('points', '<', 0)->count(),
        ];

        $query = clone $baseQuery;
        if ($filter === 'in') {
            $query->where('points', '>', 0);
        } elseif ($filter === 'out') {
            $query->where('points', '<', 0);
        }

        $transactions = $query
            ->with(['booking:id,booking_code,user_id'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(8)
            ->withQueryString();

        // Fast-path: sub-tab switch only needs the filtered transaction list + counts
        // (balance hero card & expiring lots stay static on screen)
        if ($this->isSubtabRequest($request)) {
            return $this->renderMemberSubtab(
                request: $request,
                tab: 'points',
                subtab: $filter,
                title: 'Poin Saya',
                partialView: 'member.partials.points-list',
                data: compact('transactions', 'filter'),
                counts: $filterCounts,
            );
        }

        $this->loyaltyService->expirePointsForUser($user);
        $balance = $this->loyaltyService->getBalance($user);
        $loyaltyRules = $this->loyaltyService->getRules();
        $pointValue = $loyaltyRules['point_value'];

        $expiringLots = LoyaltyTransaction::where('user_id', $user->id)
            ->where('remaining_points', '>', 0)
            ->whereNotNull('expires_at')
            ->where('expires_at', '>', now())
            ->whereIn('type', [
                LoyaltyTransactionType::Earn->value,
                LoyaltyTransactionType::Adjustment->value,
                LoyaltyTransactionType::Reversal->value,
            ])
            ->orderBy('expires_at')
            ->get(['remaining_points', 'expires_at'])
            ->groupBy(fn (LoyaltyTransaction $tx) => $tx->expires_at->format('Y-m-d'))
            ->map(function ($group) {
                $expiresAt = $group->first()->expires_at;
                $daysLeft = max(0, (int) now()->startOfDay()->diffInDays($expiresAt->copy()->startOfDay(), false));

                return [
                    'points' => (int) $group->sum('remaining_points'),
                    'expires_at' => $expiresAt,
                    'days_left' => $daysLeft,
                    'is_soon' => $daysLeft <= 60,
                ];
            })
            ->values()
            ->take(5);

        $expiringSoonPoints = (int) $expiringLots->where('is_soon', true)->sum('points');
        $nearestExpiry = $expiringLots->firstWhere('is_soon', true)['expires_at'] ?? null;

        return $this->renderMemberTab(
            request: $request,
            tab: 'points',
            title: 'Poin Saya',
            fullView: 'member.points.index',
            partialView: 'member.tabs.points',
            data: compact(
                'balance',
                'pointValue',
                'loyaltyRules',
                'transactions',
                'filter',
                'filterCounts',
                'expiringLots',
                'expiringSoonPoints',
                'nearestExpiry',
            ),
        );
    }
}
