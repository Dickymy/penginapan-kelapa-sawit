<?php

namespace App\Services;

use App\Models\RoomType;
use App\Models\User;
use Carbon\Carbon;

class PricingService
{
    public function __construct(
        private PromotionService $promotionService,
        private LoyaltyPointService $loyaltyService,
    ) {}

    /**
     * Calculate number of nights (pure function).
     */
    public function calculateNights(Carbon $checkIn, Carbon $checkOut): int
    {
        return (int) $checkIn->diffInDays($checkOut);
    }

    public function calculateQuote(RoomType $roomType, Carbon $checkIn, Carbon $checkOut): array
    {
        $nights = $this->calculateNights($checkIn, $checkOut);
        $basePrice = $roomType->base_price;

        // Ambil semua rate_overrides untuk room_type + rentang tanggal
        $overridesData = \App\Models\RateOverride::where('room_type_id', $roomType->id)
            ->whereBetween('date', [$checkIn->format('Y-m-d'), $checkOut->copy()->subDay()->format('Y-m-d')])
            ->get()
            ->keyBy(fn ($override) => $override->date->format('Y-m-d'));

        $nightPrices = [];
        $subtotal = 0;

        for ($i = 0; $i < $nights; $i++) {
            $date = $checkIn->copy()->addDays($i);
            $dateKey = $date->format('Y-m-d');
            $override = $overridesData->get($dateKey);
            $price = $override ? $override->price : $basePrice;
            $label = $override ? $override->label : null;

            $nightPrices[] = [
                'date' => $dateKey,
                'price' => $price,
                'label' => $override ? ($label ?? 'Override') : null
            ];
            $subtotal += $price;
        }

        return [
            'nights' => $nights,
            'price_per_night' => $basePrice, // base price untuk backward compat
            'night_prices' => $nightPrices,  // breakdown per malam
            'subtotal' => $subtotal,
            'promotion_discount' => 0,
            'points_discount' => 0,
            'points_redeemed' => 0,
            'total_amount' => $subtotal,
            'eligible_loyalty_amount' => $subtotal,
            'promotion' => null,
        ];
    }

    /**
     * Calculate quote with addons.
     */
    public function calculateQuoteWithAddons(array $baseQuote, array $selectedAddons): array
    {
        $addonTotal = 0;
        $addonDetails = [];
        foreach ($selectedAddons as $item) {
            // We do not use active() here so that previously purchased addons can still carry over even if deactivated by admin
            $addon = \App\Models\Addon::findOrFail($item['addon_id']);
            
            // Security: force quantity to 1 if addon type is 'single'
            $qty = $addon->isSingle() ? 1 : $item['quantity'];

            $subtotal = $addon->price * $qty;
            $addonTotal += $subtotal;
            $addonDetails[] = [
                'addon_id' => $addon->id,
                'name' => $addon->name,
                'quantity' => $qty,
                'unit_price' => $addon->price,
                'subtotal' => $subtotal,
            ];
        }

        $baseQuote['addon_total'] = $addonTotal;
        $baseQuote['addon_details'] = $addonDetails;
        $baseQuote['total_amount'] += $addonTotal;
        $baseQuote['eligible_loyalty_amount'] += $addonTotal;
        
        return $baseQuote;
    }

    /**
     * Calculate quote with promotion code applied.
     */
    public function calculateQuoteWithPromo(RoomType $roomType, Carbon $checkIn, Carbon $checkOut, string $promoCode, ?User $user = null): array
    {
        $quote = $this->calculateQuote($roomType, $checkIn, $checkOut);

        $result = $this->promotionService->validateForQuote($promoCode, $quote['subtotal'], $user);
        $discount = $result['discount'];

        $totalAmount = max(0, $quote['subtotal'] - $discount);

        $quote['promotion_discount'] = $discount;
        $quote['total_amount'] = $totalAmount;
        $quote['eligible_loyalty_amount'] = $totalAmount;
        $quote['promotion'] = $result['promotion'];

        return $quote;
    }

    /**
     * Calculate quote with loyalty points applied.
     */
    public function calculateQuoteWithPoints(RoomType $roomType, Carbon $checkIn, Carbon $checkOut, int $requestedPoints, User $user): array
    {
        if (! $this->loyaltyService->isEnabled()) {
            throw new \RuntimeException('Program poin loyalitas sedang tidak aktif.');
        }

        $quote = $this->calculateQuote($roomType, $checkIn, $checkOut);

        $pointValue = $this->loyaltyService->pointValue();
        $maxPercent = $this->loyaltyService->maxRedemptionPercent();
        $minRedeem = $this->loyaltyService->minRedeemPoints();
        $formattedMinRedeem = LoyaltyPointService::formatPoints($minRedeem);

        $balance = $this->loyaltyService->getSpendableBalance($user);

        if ($requestedPoints < $minRedeem) {
            throw new \RuntimeException("Minimum penukaran {$formattedMinRedeem} poin.");
        }

        if ($requestedPoints > $balance) {
            throw new \RuntimeException('Saldo poin tidak mencukupi.');
        }

        $maxDiscount = (int) floor($quote['subtotal'] * $maxPercent / 100);
        $maxPointsByCap = $pointValue > 0 ? (int) floor($maxDiscount / $pointValue) : 0;
        $actualPoints = min($requestedPoints, $maxPointsByCap);
        $actualDiscount = $actualPoints * $pointValue;

        if ($actualPoints < $minRedeem) {
            throw new \RuntimeException("Minimum penukaran {$formattedMinRedeem} poin.");
        }

        $totalAmount = max(0, $quote['subtotal'] - $actualDiscount);

        $quote['points_discount'] = $actualDiscount;
        $quote['points_redeemed'] = $actualPoints;
        $quote['total_amount'] = $totalAmount;
        // Points discount is NOT eligible for loyalty earn
        $quote['eligible_loyalty_amount'] = $totalAmount;

        return $quote;
    }

    /**
     * Calculate comprehensive quote considering promo code, addons, and loyalty points altogether.
     */
    public function calculateFullQuote(
        RoomType $roomType,
        Carbon $checkIn,
        Carbon $checkOut,
        ?string $promoCode = null,
        bool $usePoints = false,
        array $selectedAddons = [],
        ?User $user = null
    ): array {
        $quote = $this->calculateQuote($roomType, $checkIn, $checkOut);

        // Business rule (V1): promo code and loyalty points cannot be combined
        if (!empty($promoCode) && $usePoints) {
            throw new \RuntimeException('Kode promo dan poin loyalitas tidak dapat digabung dalam satu pemesanan.');
        }

        // 1. Promo code applied to room subtotal
        if (!empty($promoCode)) {
            $result = $this->promotionService->validateForQuote($promoCode, $quote['subtotal'], $user);
            $quote['promotion_discount'] = $result['discount'];
            $quote['promotion'] = $result['promotion'];
        }

        // 2. Addons added to total
        if (!empty($selectedAddons)) {
            $quote = $this->calculateQuoteWithAddons($quote, $selectedAddons);
        }

        // 3. Loyalty points (applied against remaining payable amount when no promo is active)
        $subtotalWithAddons = $quote['subtotal'] + ($quote['addon_total'] ?? 0);
        $remainingBeforePoints = max(0, $subtotalWithAddons - $quote['promotion_discount']);

        if ($usePoints && $user && $remainingBeforePoints > 0 && empty($promoCode) && $this->loyaltyService->isEnabled()) {
            $pointValue = $this->loyaltyService->pointValue();
            $maxPercent = $this->loyaltyService->maxRedemptionPercent();
            $minRedeem = $this->loyaltyService->minRedeemPoints();

            $balance = $this->loyaltyService->getSpendableBalance($user);

            if ($balance >= $minRedeem) {
                // Max discount based on base room subtotal policy percentage, rounded cleanly to whole points
                $maxDiscountAllowed = (int) floor($quote['subtotal'] * ($maxPercent / 100));
                $maxPossible = min($maxDiscountAllowed, $remainingBeforePoints);
                $maxPointsAllowed = (int) floor($maxPossible / $pointValue);
                $actualPoints = min($balance, $maxPointsAllowed);

                if ($actualPoints >= $minRedeem) {
                    $quote['points_discount'] = $actualPoints * $pointValue;
                    $quote['points_redeemed'] = $actualPoints;
                }
            }
        }

        $finalTotal = max(0, $subtotalWithAddons - $quote['promotion_discount'] - $quote['points_discount']);
        $quote['total_amount'] = $finalTotal;
        $quote['eligible_loyalty_amount'] = $finalTotal;

        return $quote;
    }
}
