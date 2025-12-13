<?php

namespace YourVendor\UserDiscounts\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use YourVendor\UserDiscounts\Events\DiscountApplied;
use YourVendor\UserDiscounts\Events\DiscountAssigned;
use YourVendor\UserDiscounts\Events\DiscountRevoked;
use YourVendor\UserDiscounts\Models\Discount;
use YourVendor\UserDiscounts\Models\DiscountAudit;
use YourVendor\UserDiscounts\Models\UserDiscount;

class DiscountManager
{
    public function assign(int $userId, int $discountId): UserDiscount
    {
        $discount = Discount::findOrFail($discountId);

        $userDiscount = UserDiscount::firstOrCreate(
            [
                'user_id' => $userId,
                'discount_id' => $discountId,
            ],
            [
                'assigned_at' => now(),
                'usage_count' => 0,
            ]
        );

        // If it was revoked, un-revoke it
        if ($userDiscount->revoked_at) {
            $userDiscount->update(['revoked_at' => null]);
        }

        DiscountAudit::create([
            'user_id' => $userId,
            'discount_id' => $discountId,
            'action' => 'assigned',
        ]);

        Event::dispatch(new DiscountAssigned($userId, $discount));

        return $userDiscount;
    }

    public function revoke(int $userId, int $discountId): bool
    {
        $userDiscount = UserDiscount::where('user_id', $userId)
            ->where('discount_id', $discountId)
            ->first();

        if (!$userDiscount || $userDiscount->isRevoked()) {
            return false;
        }

        $userDiscount->update(['revoked_at' => now()]);

        DiscountAudit::create([
            'user_id' => $userId,
            'discount_id' => $discountId,
            'action' => 'revoked',
        ]);

        Event::dispatch(new DiscountRevoked($userId, $userDiscount->discount));

        return true;
    }

    public function eligibleFor(int $userId, int $discountId): bool
    {
        $userDiscount = UserDiscount::with('discount')
            ->where('user_id', $userId)
            ->where('discount_id', $discountId)
            ->whereNull('revoked_at')
            ->first();

        if (!$userDiscount) {
            return false;
        }

        if (!$userDiscount->discount->isValid()) {
            return false;
        }

        if ($userDiscount->hasReachedUsageLimit()) {
            return false;
        }

        return true;
    }

    public function apply(int $userId, float $amount): float
    {
        return DB::transaction(function () use ($userId, $amount) {
            $eligibleDiscounts = $this->getEligibleDiscounts($userId);

            if ($eligibleDiscounts->isEmpty()) {
                return $amount;
            }

            $sortedDiscounts = $this->sortDiscounts($eligibleDiscounts);
            $finalAmount = $amount;
            $totalPercentage = 0;
            $appliedDiscounts = [];

            foreach ($sortedDiscounts as $userDiscount) {
                $discount = $userDiscount->discount;

                if ($discount->type === 'percentage') {
                    $maxCap = config('user-discounts.max_percentage_cap');
                    if ($maxCap && ($totalPercentage + $discount->value) > $maxCap) {
                        continue;
                    }
                    $totalPercentage += $discount->value;
                    $finalAmount = $finalAmount * (1 - ($discount->value / 100));
                } else {
                    $finalAmount = max(0, $finalAmount - $discount->value);
                }

                // Increment usage count with lock to prevent race conditions
                $userDiscount->lockForUpdate()->increment('usage_count');

                $appliedDiscounts[] = [
                    'id' => $discount->id,
                    'code' => $discount->code,
                    'type' => $discount->type,
                    'value' => $discount->value,
                ];
            }

            $finalAmount = $this->roundAmount($finalAmount);

            // Create audit records
            foreach ($appliedDiscounts as $discountData) {
                DiscountAudit::create([
                    'user_id' => $userId,
                    'discount_id' => $discountData['id'],
                    'action' => 'applied',
                    'original_amount' => $amount,
                    'discount_amount' => $amount - $finalAmount,
                    'final_amount' => $finalAmount,
                    'metadata' => $discountData,
                ]);
            }

            Event::dispatch(new DiscountApplied($userId, $amount, $finalAmount, $appliedDiscounts));

            return $finalAmount;
        });
    }

    protected function getEligibleDiscounts(int $userId)
    {
        return UserDiscount::with('discount')
            ->where('user_id', $userId)
            ->whereNull('revoked_at')
            ->whereHas('discount', function ($query) {
                $query->where('is_active', true);
            })
            ->lockForUpdate()
            ->get()
            ->filter(function ($userDiscount) {
                return $userDiscount->discount->isValid() 
                    && !$userDiscount->hasReachedUsageLimit();
            });
    }

    protected function sortDiscounts($discounts)
    {
        $order = config('user-discounts.stacking_order', 'percentage_first');

        return $discounts->sort(function ($a, $b) use ($order) {
            if ($order === 'percentage_first') {
                if ($a->discount->type === 'percentage' && $b->discount->type === 'fixed') {
                    return -1;
                }
                if ($a->discount->type === 'fixed' && $b->discount->type === 'percentage') {
                    return 1;
                }
            } elseif ($order === 'fixed_first') {
                if ($a->discount->type === 'fixed' && $b->discount->type === 'percentage') {
                    return -1;
                }
                if ($a->discount->type === 'percentage' && $b->discount->type === 'fixed') {
                    return 1;
                }
            }

            return $a->created_at <=> $b->created_at;
        });
    }

    protected function roundAmount(float $amount): float
    {
        $precision = config('user-discounts.rounding_precision', 2);
        $mode = config('user-discounts.rounding_mode', 'half_up');

        return match ($mode) {
            'up' => ceil($amount * pow(10, $precision)) / pow(10, $precision),
            'down' => floor($amount * pow(10, $precision)) / pow(10, $precision),
            'half_down' => round($amount, $precision, PHP_ROUND_HALF_DOWN),
            default => round($amount, $precision, PHP_ROUND_HALF_UP),
        };
    }
}
