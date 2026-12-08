<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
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

        $query = User::query();
        if ($search !== '') {
            $escaped = str_replace(['%', '_'], ['\\%', '\\_'], $search);
            $query->where(function ($q) use ($escaped) {
                $q->where('name', 'like', "%{$escaped}%")
                    ->orWhere('email', 'like', "%{$escaped}%")
                    ->orWhere('whatsapp', 'like', "%{$escaped}%");
            });
        }

        $users = $query
            ->orderByDesc('loyalty_balance_cache')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.loyalty.index', compact('users', 'search'));
    }

    public function show(User $user): View
    {
        $transactions = LoyaltyTransaction::where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(30);

        $balance = $this->loyaltyService->getBalance($user);

        return view('admin.loyalty.show', compact('user', 'transactions', 'balance'));
    }

    public function adjust(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'points' => 'required|integer|not_in:0',
            'reason' => 'required|string|max:255',
        ]);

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
