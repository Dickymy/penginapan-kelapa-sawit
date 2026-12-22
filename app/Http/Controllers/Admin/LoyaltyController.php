<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LoyaltyTransactionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdjustLoyaltyPointsRequest;
use App\Models\AuditLog;
use App\Models\LoyaltyTransaction;
use App\Models\User;
use App\Services\LoyaltyPointService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LoyaltyController extends Controller
{
    public function __construct(
        private readonly LoyaltyPointService $loyaltyService,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));
        $filter = (string) $request->input('filter', 'all');
        if (! in_array($filter, ['all', 'has_balance'], true)) {
            $filter = 'all';
        }

        $query = User::query();
        if ($search !== '') {
            $escaped = str_replace(['%', '_'], ['\\%', '\\_'], $search);
            $query->where(function ($q) use ($escaped) {
                $q->where('name', 'like', "%{$escaped}%")
                    ->orWhere('email', 'like', "%{$escaped}%")
                    ->orWhere('whatsapp', 'like', "%{$escaped}%");
            });
        }

        if ($filter === 'has_balance') {
            $query->where('loyalty_balance_cache', '>', 0);
        }

        $users = $query
            ->orderByDesc('loyalty_balance_cache')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $activeLotTypes = [
            LoyaltyTransactionType::Earn->value,
            LoyaltyTransactionType::Adjustment->value,
            LoyaltyTransactionType::Reversal->value,
        ];

        $totalActivePoints = (int) LoyaltyTransaction::where('remaining_points', '>', 0)
            ->where(function ($q) {
                $q->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->whereIn('type', $activeLotTypes)
            ->sum('remaining_points');

        $redeemedThisMonth = (int) abs(LoyaltyTransaction::where('type', LoyaltyTransactionType::Redeem->value)
            ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('points'));

        $expiringSoonPoints = (int) LoyaltyTransaction::where('remaining_points', '>', 0)
            ->whereNotNull('expires_at')
            ->whereBetween('expires_at', [now(), now()->copy()->addDays(30)])
            ->whereIn('type', $activeLotTypes)
            ->sum('remaining_points');

        $loyaltyRules = $this->loyaltyService->getRules();

        return view('admin.loyalty.index', compact(
            'users',
            'search',
            'filter',
            'totalActivePoints',
            'redeemedThisMonth',
            'expiringSoonPoints',
            'loyaltyRules',
        ));
    }

    public function show(User $user): View
    {
        $this->loyaltyService->expirePointsForUser($user);

        $transactions = LoyaltyTransaction::where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(30);

        $balance = $this->loyaltyService->getBalance($user);
        $loyaltyRules = $this->loyaltyService->getRules();

        return view('admin.loyalty.show', compact('user', 'transactions', 'balance', 'loyaltyRules'));
    }

    public function adjust(AdjustLoyaltyPointsRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();

        $admin = $request->user('admin');
        $pointsBefore = $this->loyaltyService->getBalance($user);

        try {
            $this->loyaltyService->adjustPoints(
                $user,
                (int) $validated['points'],
                $validated['reason'],
                $admin,
            );
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->withErrors([
                'points' => $e->getMessage(),
            ]);
        }

        AuditLog::record(
            action: 'loyalty_adjusted',
            actorType: 'admin',
            actorId: $admin->id,
            subjectType: 'user',
            subjectId: $user->id,
            before: ['balance' => $pointsBefore],
            after: ['balance' => $pointsBefore + (int) $validated['points']],
            metadata: [
                'points_delta' => (int) $validated['points'],
                'reason' => $validated['reason'],
            ],
        );

        return redirect()
            ->route('admin.loyalty.show', $user)
            ->with('success', 'Poin berhasil disesuaikan.');
    }
}
