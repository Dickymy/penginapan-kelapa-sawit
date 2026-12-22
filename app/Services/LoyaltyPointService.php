<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\LoyaltyTransactionType;
use App\Models\Admin;
use App\Models\Booking;
use App\Models\LoyaltyPointAllocation;
use App\Models\LoyaltyTransaction;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class LoyaltyPointService
{
    public const POINT_VALUE_RUPIAH = 1;

    public static function formatPoints(int $points): string
    {
        return number_format($points, 0, ',', '.');
    }

    public function isEnabled(): bool
    {
        return (bool) Setting::get('loyalty', 'enabled', config('loyalty.enabled', true));
    }

    /**
     * Nilai tetap 1 poin dalam Rupiah: 1 poin = Rp1 (1.000 poin = Rp1.000).
     */
    public function pointValue(): int
    {
        return self::POINT_VALUE_RUPIAH;
    }

    public function earnRatePercent(): int
    {
        $rate = (int) Setting::get('loyalty', 'earn_rate_percent', config('loyalty.earn_rate_percent', 5));

        return max(0, min(100, $rate));
    }

    public function minRedeemPoints(): int
    {
        $min = (int) Setting::get('loyalty', 'min_redeem', config('loyalty.min_redeem', 5000));

        return max(1, $min);
    }

    public function maxRedemptionPercent(): int
    {
        $max = (int) Setting::get('loyalty', 'max_redemption_percent', config('loyalty.max_redemption_percent', 20));

        return max(0, min(100, $max));
    }

    public function expiryMonths(): int
    {
        $months = (int) Setting::get('loyalty', 'expiry_months', config('loyalty.expiry_months', 18));

        return max(1, $months);
    }

    /**
     * Ringkasan seluruh aturan poin loyalitas yang sedang aktif.
     *
     * @return array{enabled: bool, point_value: int, earn_rate_percent: int, min_redeem: int, max_redemption_percent: int, expiry_months: int}
     */
    public function getRules(): array
    {
        return [
            'enabled' => $this->isEnabled(),
            'point_value' => $this->pointValue(),
            'earn_rate_percent' => $this->earnRatePercent(),
            'min_redeem' => $this->minRedeemPoints(),
            'max_redemption_percent' => $this->maxRedemptionPercent(),
            'expiry_months' => $this->expiryMonths(),
        ];
    }

    public function getBalance(User $user): int
    {
        return (int) LoyaltyTransaction::where('user_id', $user->id)->sum('points');
    }

    /**
     * Expire any overdue lots for a user if present, synchronize cache, and return active balance.
     */
    public function expireIfNeededAndGetBalance(User $user): int
    {
        $hasOverdue = LoyaltyTransaction::where('user_id', $user->id)
            ->where('remaining_points', '>', 0)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->exists();

        if ($hasOverdue) {
            $this->expirePointsForUser($user);
        }

        $spendable = $this->getSpendableBalance($user);

        if ((int) $user->loyalty_balance_cache !== $spendable) {
            $user->update(['loyalty_balance_cache' => $spendable]);
        }

        return $spendable;
    }

    /**
     * Estimate loyalty points earned for a given eligible Rupiah amount.
     * Formula (1 Poin = Rp1): floor(eligible_amount * earn_rate_percent / 100).
     */
    public function estimateEarnPoints(int $eligibleAmount): int
    {
        if (! $this->isEnabled() || $eligibleAmount <= 0) {
            return 0;
        }

        $earnRatePercent = $this->earnRatePercent();
        if ($earnRatePercent <= 0) {
            return 0;
        }

        return (int) floor(($eligibleAmount * $earnRatePercent) / 100);
    }

    /**
     * Estimate loyalty points a member booking will earn upon completion.
     */
    public function estimateForBooking(Booking $booking): int
    {
        if (! $booking->user_id || ! $this->isEnabled()) {
            return 0;
        }

        if (in_array($booking->status, [
            BookingStatus::Cancelled,
            BookingStatus::Expired,
            BookingStatus::NoShow,
        ], true)) {
            return 0;
        }

        $eligibleSources = config('booking.eligible_sources', ['website', 'whatsapp', 'walk_in']);
        if (! in_array($booking->source->value, $eligibleSources, true)) {
            return 0;
        }

        return $this->estimateEarnPoints((int) $booking->eligible_loyalty_amount);
    }

    /**
     * Get actual points already awarded for a completed booking, if any.
     */
    public function getEarnedPointsForBooking(Booking $booking): int
    {
        return (int) LoyaltyTransaction::where('idempotency_key', "earn:booking:{$booking->id}")
            ->value('points');
    }

    /**
     * Spendable (non-expired) point balance available for redemption.
     */
    public function getSpendableBalance(User $user): int
    {
        return (int) LoyaltyTransaction::where('user_id', $user->id)
            ->where('remaining_points', '>', 0)
            ->where(function ($q) {
                $q->whereNull('expires_at')
                  ->orWhere('expires_at', '>', now());
            })
            ->whereIn('type', [
                LoyaltyTransactionType::Earn->value,
                LoyaltyTransactionType::Adjustment->value,
                LoyaltyTransactionType::Reversal->value,
            ])
            ->sum('remaining_points');
    }

    public function awardForCompletedBooking(Booking $booking): void
    {
        if (! $this->isEnabled()) {
            return;
        }
        if ($booking->status !== BookingStatus::Completed) {
            return;
        }
        if (!$booking->user_id) {
            return;
        }

        $eligibleSources = config('booking.eligible_sources', ['website', 'whatsapp', 'walk_in']);
        if (!in_array($booking->source->value, $eligibleSources, true)) {
            return;
        }

        $idempotencyKey = "earn:booking:{$booking->id}";
        $points = $this->estimateEarnPoints((int) $booking->eligible_loyalty_amount);
        if ($points <= 0) {
            return;
        }

        $expiryMonths = $this->expiryMonths();

        DB::transaction(function () use ($booking, $points, $idempotencyKey, $expiryMonths) {
            $user = User::where('id', $booking->user_id)->lockForUpdate()->first();
            if (! $user) {
                return;
            }

            if (LoyaltyTransaction::where('idempotency_key', $idempotencyKey)->exists()) {
                return;
            }

            $currentBalance = $this->getBalance($user);

            LoyaltyTransaction::create([
                'user_id' => $user->id,
                'booking_id' => $booking->id,
                'type' => LoyaltyTransactionType::Earn->value,
                'points' => $points,
                'balance_after' => $currentBalance + $points,
                'remaining_points' => $points,
                'description' => "Poin dari booking {$booking->booking_code}",
                'expires_at' => now()->addMonths($expiryMonths),
                'idempotency_key' => $idempotencyKey,
            ]);

            $user->update(['loyalty_balance_cache' => $currentBalance + $points]);
        });
    }

    public function redeemForBooking(User $user, Booking $booking, int $requestedPoints): int
    {
        if (! $this->isEnabled()) {
            throw new \RuntimeException('Program poin loyalitas sedang tidak aktif.');
        }

        $pointValue = $this->pointValue();
        $maxPercent = $this->maxRedemptionPercent();
        $minRedeem = $this->minRedeemPoints();
        $formattedMinRedeem = self::formatPoints($minRedeem);

        if ($requestedPoints < $minRedeem) {
            throw new \RuntimeException("Minimum penukaran {$formattedMinRedeem} poin.");
        }

        $maxDiscount = (int) floor($booking->subtotal * $maxPercent / 100);
        $maxPointsByCap = (int) floor($maxDiscount / $pointValue);
        $actualPoints = min($requestedPoints, $maxPointsByCap);
        $actualDiscount = $actualPoints * $pointValue;

        if ($actualPoints < $minRedeem) {
            throw new \RuntimeException("Minimum penukaran {$formattedMinRedeem} poin.");
        }

        $idempotencyKey = "redeem:booking:{$booking->id}";

        DB::transaction(function () use ($user, $booking, $actualPoints, $idempotencyKey) {
            $user = User::where('id', $user->id)->lockForUpdate()->first();

            if (LoyaltyTransaction::where('idempotency_key', $idempotencyKey)->exists()) {
                return;
            }

            // Get available lots (FIFO by expiry, allowing non-expiring lots last)
            $lots = LoyaltyTransaction::where('user_id', $user->id)
                ->where('remaining_points', '>', 0)
                ->where(function ($q) {
                    $q->whereNull('expires_at')
                      ->orWhere('expires_at', '>', now());
                })
                ->whereIn('type', [
                    LoyaltyTransactionType::Earn->value,
                    LoyaltyTransactionType::Adjustment->value,
                    LoyaltyTransactionType::Reversal->value,
                ])
                ->orderByRaw('CASE WHEN expires_at IS NULL THEN 1 ELSE 0 END')
                ->orderBy('expires_at')
                ->orderBy('created_at')
                ->lockForUpdate()
                ->get();

            $totalAvailable = $lots->sum('remaining_points');
            if ($totalAvailable < $actualPoints) {
                throw new \RuntimeException('Saldo poin tidak mencukupi.');
            }

            $currentBalance = $this->getBalance($user);

            $debit = LoyaltyTransaction::create([
                'user_id' => $user->id,
                'booking_id' => $booking->id,
                'type' => LoyaltyTransactionType::Redeem->value,
                'points' => -$actualPoints,
                'balance_after' => $currentBalance - $actualPoints,
                'remaining_points' => 0,
                'description' => "Redeem untuk booking {$booking->booking_code}",
                'idempotency_key' => $idempotencyKey,
            ]);

            // Allocate from lots (FIFO)
            $remaining = $actualPoints;
            foreach ($lots as $lot) {
                if ($remaining <= 0) {
                    break;
                }
                $take = min($remaining, $lot->remaining_points);

                LoyaltyPointAllocation::create([
                    'debit_transaction_id' => $debit->id,
                    'credit_transaction_id' => $lot->id,
                    'points' => $take,
                ]);

                $lot->decrement('remaining_points', $take);
                $remaining -= $take;
            }

            $user->update(['loyalty_balance_cache' => $currentBalance - $actualPoints]);
        });

        return $actualDiscount;
    }

    public function reverseRedemptionForBooking(Booking $booking): void
    {
        $idempotencyKey = "reversal:redeem:booking:{$booking->id}";
        if (LoyaltyTransaction::where('idempotency_key', $idempotencyKey)->exists()) {
            return;
        }

        $redeemTx = LoyaltyTransaction::where('booking_id', $booking->id)
            ->where('type', LoyaltyTransactionType::Redeem->value)
            ->first();

        if (!$redeemTx) {
            return;
        }

        DB::transaction(function () use ($booking, $redeemTx, $idempotencyKey) {
            $user = User::where('id', $redeemTx->user_id)->lockForUpdate()->first();
            if (! $user) {
                return;
            }
            if (LoyaltyTransaction::where('idempotency_key', $idempotencyKey)->exists()) {
                return;
            }

            $pointsToReturn = abs($redeemTx->points);
            $currentBalance = $this->getBalance($user);

            // Restore allocations to still-valid lots; track any points from already-expired lots so they don't become phantom points
            $allocations = LoyaltyPointAllocation::where('debit_transaction_id', $redeemTx->id)->get();
            $expiredRestoredPoints = 0;

            foreach ($allocations as $alloc) {
                $creditLot = LoyaltyTransaction::where('id', $alloc->credit_transaction_id)->lockForUpdate()->first();
                if ($creditLot && ($creditLot->expires_at === null || $creditLot->expires_at->isFuture())) {
                    $creditLot->increment('remaining_points', $alloc->points);
                } else {
                    $expiredRestoredPoints += (int) $alloc->points;
                }
            }

            LoyaltyTransaction::create([
                'user_id' => $user->id,
                'booking_id' => $booking->id,
                'type' => LoyaltyTransactionType::Reversal->value,
                'points' => $pointsToReturn,
                'balance_after' => $currentBalance + $pointsToReturn,
                'remaining_points' => $expiredRestoredPoints,
                'expires_at' => $expiredRestoredPoints > 0 ? now()->addDays(30) : null,
                'description' => "Pembalikan redeem booking {$booking->booking_code}",
                'source_transaction_id' => $redeemTx->id,
                'idempotency_key' => $idempotencyKey,
            ]);

            $user->update(['loyalty_balance_cache' => $currentBalance + $pointsToReturn]);
        });
    }

    public function expirePointsForUser(User $user): void
    {
        $lots = LoyaltyTransaction::where('user_id', $user->id)
            ->where('remaining_points', '>', 0)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->get();

        foreach ($lots as $lot) {
            $idempotencyKey = "expire:loyalty_transaction:{$lot->id}";
            if (LoyaltyTransaction::where('idempotency_key', $idempotencyKey)->exists()) {
                continue;
            }

            DB::transaction(function () use ($user, $lot, $idempotencyKey) {
                $user = User::where('id', $user->id)->lockForUpdate()->first();
                $lot = LoyaltyTransaction::where('id', $lot->id)->lockForUpdate()->first();
                if ($lot->remaining_points <= 0) {
                    return;
                }

                $expirePoints = $lot->remaining_points;
                $currentBalance = $this->getBalance($user);

                $debit = LoyaltyTransaction::create([
                    'user_id' => $user->id,
                    'type' => LoyaltyTransactionType::Expire->value,
                    'points' => -$expirePoints,
                    'balance_after' => $currentBalance - $expirePoints,
                    'remaining_points' => 0,
                    'description' => 'Poin kedaluwarsa',
                    'source_transaction_id' => $lot->id,
                    'idempotency_key' => $idempotencyKey,
                ]);

                LoyaltyPointAllocation::create([
                    'debit_transaction_id' => $debit->id,
                    'credit_transaction_id' => $lot->id,
                    'points' => $expirePoints,
                ]);

                $lot->update(['remaining_points' => 0]);
                $user->update(['loyalty_balance_cache' => $currentBalance - $expirePoints]);
            });
        }
    }

    public function adjustPoints(User $user, int $points, string $reason, Admin $admin): void
    {
        // Process any overdue lots first so ledger balance and spendable lots stay aligned
        if ($points < 0) {
            $this->expirePointsForUser($user);
        }

        $expiryMonths = $this->expiryMonths();

        DB::transaction(function () use ($user, $points, $reason, $admin, $expiryMonths) {
            $user = User::where('id', $user->id)->lockForUpdate()->firstOrFail();
            $currentBalance = $this->getBalance($user);

            if ($points < 0) {
                $lots = LoyaltyTransaction::where('user_id', $user->id)
                    ->where('remaining_points', '>', 0)
                    ->where(function ($q) {
                        $q->whereNull('expires_at')
                          ->orWhere('expires_at', '>', now());
                    })
                    ->whereIn('type', [
                        LoyaltyTransactionType::Earn->value,
                        LoyaltyTransactionType::Adjustment->value,
                        LoyaltyTransactionType::Reversal->value,
                    ])
                    ->orderByRaw('CASE WHEN expires_at IS NULL THEN 1 ELSE 0 END')
                    ->orderBy('expires_at')
                    ->orderBy('created_at')
                    ->lockForUpdate()
                    ->get();

                $spendableAvailable = (int) $lots->sum('remaining_points');
                if (($currentBalance + $points) < 0 || $spendableAvailable < abs($points)) {
                    $formattedCurrent = self::formatPoints(min($currentBalance, $spendableAvailable));
                    throw new \InvalidArgumentException("Pengurangan melebihi saldo poin aktif member saat ini ({$formattedCurrent} poin).");
                }
            }

            $tx = LoyaltyTransaction::create([
                'user_id' => $user->id,
                'type' => LoyaltyTransactionType::Adjustment->value,
                'points' => $points,
                'balance_after' => $currentBalance + $points,
                'remaining_points' => $points > 0 ? $points : 0,
                'description' => $reason,
                'expires_at' => $points > 0 ? now()->addMonths($expiryMonths) : null,
                'created_by_admin_id' => $admin->id,
                'idempotency_key' => 'adjust:' . \Illuminate\Support\Str::uuid(),
            ]);

            // When deducting points manually, also consume FIFO remaining_points from active lots (including Reversal lots)
            if ($points < 0) {
                $remainingToDeduct = abs($points);
                foreach ($lots as $lot) {
                    if ($remainingToDeduct <= 0) {
                        break;
                    }
                    $take = min($remainingToDeduct, $lot->remaining_points);

                    LoyaltyPointAllocation::create([
                        'debit_transaction_id' => $tx->id,
                        'credit_transaction_id' => $lot->id,
                        'points' => $take,
                    ]);

                    $lot->decrement('remaining_points', $take);
                    $remainingToDeduct -= $take;
                }
            }

            $user->update(['loyalty_balance_cache' => $currentBalance + $points]);
        });
    }
}
