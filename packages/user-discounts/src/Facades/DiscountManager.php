<?php

namespace YourVendor\UserDiscounts\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \YourVendor\UserDiscounts\Models\UserDiscount assign(int $userId, int $discountId)
 * @method static bool revoke(int $userId, int $discountId)
 * @method static bool eligibleFor(int $userId, int $discountId)
 * @method static float apply(int $userId, float $amount)
 */
class DiscountManager extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'discount-manager';
    }
}
