# Quick Start Guide

## Installation

1. The package is already in your Laravel application at `packages/user-discounts/`

2. Update autoloader:
```bash
composer dump-autoload
```

3. Run migrations:
```bash
php artisan migrate
```

4. (Optional) Publish config:
```bash
php artisan vendor:publish --tag=user-discounts-config
```

## Basic Usage

### 1. Create Discounts

```php
use YourVendor\UserDiscounts\Models\Discount;

// Percentage discount
$percentDiscount = Discount::create([
    'code' => 'SUMMER20',
    'name' => 'Summer Sale 20%',
    'type' => 'percentage',
    'value' => 20,
    'is_active' => true,
    'starts_at' => now(),
    'expires_at' => now()->addDays(30),
    'usage_limit_per_user' => 5,
]);

// Fixed amount discount
$fixedDiscount = Discount::create([
    'code' => 'SAVE10',
    'name' => 'Save $10',
    'type' => 'fixed',
    'value' => 10,
    'is_active' => true,
]);
```

### 2. Assign Discounts to Users

```php
use YourVendor\UserDiscounts\Facades\DiscountManager;

$userId = 1;
$discountId = $percentDiscount->id;

DiscountManager::assign($userId, $discountId);
```

### 3. Check Eligibility

```php
if (DiscountManager::eligibleFor($userId, $discountId)) {
    echo "User is eligible for this discount!";
}
```

### 4. Apply Discounts

```php
$originalPrice = 100.00;
$finalPrice = DiscountManager::apply($userId, $originalPrice);

echo "Original: $" . $originalPrice;
echo "Final: $" . $finalPrice;
```

### 5. Revoke Discounts

```php
DiscountManager::revoke($userId, $discountId);
```

## Complete Example

```php
use YourVendor\UserDiscounts\Facades\DiscountManager;
use YourVendor\UserDiscounts\Models\Discount;

// Create discount
$discount = Discount::create([
    'code' => 'WELCOME25',
    'name' => 'Welcome Discount',
    'type' => 'percentage',
    'value' => 25,
    'is_active' => true,
    'usage_limit_per_user' => 1,
]);

// Assign to new user
$userId = auth()->id();
DiscountManager::assign($userId, $discount->id);

// In checkout process
$cartTotal = 200.00;

if (DiscountManager::eligibleFor($userId, $discount->id)) {
    $finalTotal = DiscountManager::apply($userId, $cartTotal);
    // $finalTotal = 150.00 (25% off)
    
    echo "Discount applied! You saved $" . ($cartTotal - $finalTotal);
}
```

## Listening to Events

In your `EventServiceProvider`:

```php
use YourVendor\UserDiscounts\Events\DiscountApplied;
use YourVendor\UserDiscounts\Events\DiscountAssigned;
use YourVendor\UserDiscounts\Events\DiscountRevoked;

protected $listen = [
    DiscountAssigned::class => [
        SendDiscountAssignedEmail::class,
    ],
    DiscountApplied::class => [
        LogDiscountUsage::class,
    ],
    DiscountRevoked::class => [
        NotifyUserDiscountRevoked::class,
    ],
];
```

## Configuration

Edit `config/user-discounts.php`:

```php
return [
    // Order: 'percentage_first', 'fixed_first', 'created_at'
    'stacking_order' => 'percentage_first',
    
    // Maximum total percentage (null = no limit)
    'max_percentage_cap' => 100,
    
    // Rounding: 'up', 'down', 'half_up', 'half_down'
    'rounding_mode' => 'half_up',
    
    // Decimal places
    'rounding_precision' => 2,
];
```

## Testing

Run the package tests:

```bash
cd packages/user-discounts
vendor/bin/phpunit
```

## Audit Trail

All actions are automatically logged in the `discount_audits` table:

```php
use YourVendor\UserDiscounts\Models\DiscountAudit;

// Get user's discount history
$audits = DiscountAudit::where('user_id', $userId)
    ->orderBy('created_at', 'desc')
    ->get();

foreach ($audits as $audit) {
    echo $audit->action; // 'assigned', 'applied', 'revoked'
    echo $audit->original_amount;
    echo $audit->final_amount;
}
```

## Common Scenarios

### Multiple Discounts

```php
// User can have multiple discounts
DiscountManager::assign($userId, $discount1->id);
DiscountManager::assign($userId, $discount2->id);

// All eligible discounts are applied automatically
$finalPrice = DiscountManager::apply($userId, 100.00);
```

### Limited Use Discounts

```php
$discount = Discount::create([
    'code' => 'FIRST3',
    'name' => 'First 3 Orders',
    'type' => 'percentage',
    'value' => 15,
    'is_active' => true,
    'usage_limit_per_user' => 3, // Can only use 3 times
]);
```

### Time-Limited Discounts

```php
$discount = Discount::create([
    'code' => 'FLASH24',
    'name' => '24 Hour Flash Sale',
    'type' => 'percentage',
    'value' => 30,
    'is_active' => true,
    'starts_at' => now(),
    'expires_at' => now()->addHours(24),
]);
```

## Troubleshooting

**Discount not applying?**
- Check if discount is active (`is_active = true`)
- Verify dates (not expired, started)
- Check usage limit not reached
- Ensure discount is assigned to user
- Verify discount not revoked

**Need to reset usage count?**
```php
$userDiscount = UserDiscount::where('user_id', $userId)
    ->where('discount_id', $discountId)
    ->first();
    
$userDiscount->update(['usage_count' => 0]);
```
