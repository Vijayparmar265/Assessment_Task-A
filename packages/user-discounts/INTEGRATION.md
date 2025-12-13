# Integration Guide

## Installation in Laravel Application

1. The package is already configured in your `composer.json` via the local path repository.

2. Run composer dump-autoload:
```bash
composer dump-autoload
```

3. Publish configuration:
```bash
php artisan vendor:publish --tag=user-discounts-config
```

4. Run migrations:
```bash
php artisan migrate
```

## Usage Examples

### Basic Usage

```php
use YourVendor\UserDiscounts\Facades\DiscountManager;
use YourVendor\UserDiscounts\Models\Discount;

// Create a discount
$discount = Discount::create([
    'code' => 'SUMMER2024',
    'name' => 'Summer Sale',
    'type' => 'percentage',
    'value' => 20,
    'is_active' => true,
    'usage_limit_per_user' => 5,
]);

// Assign to user
DiscountManager::assign($userId, $discount->id);

// Check eligibility
if (DiscountManager::eligibleFor($userId, $discount->id)) {
    // Apply discount
    $finalPrice = DiscountManager::apply($userId, $originalPrice);
}

// Revoke discount
DiscountManager::revoke($userId, $discount->id);
```

### Event Listeners

```php
// In EventServiceProvider
protected $listen = [
    \YourVendor\UserDiscounts\Events\DiscountApplied::class => [
        \App\Listeners\SendDiscountAppliedNotification::class,
    ],
];
```

### Configuration

Edit `config/user-discounts.php`:

```php
return [
    'stacking_order' => 'percentage_first', // or 'fixed_first', 'created_at'
    'max_percentage_cap' => 100,
    'rounding_mode' => 'half_up', // or 'up', 'down', 'half_down'
    'rounding_precision' => 2,
];
```

## Running Tests

From the package directory:

```bash
cd packages/user-discounts
composer install
vendor/bin/phpunit
```

Or from the main application:

```bash
cd packages/user-discounts
../../vendor/bin/phpunit
```
