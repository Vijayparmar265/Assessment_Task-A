# User Discounts Package

A reusable Laravel package for managing user-level discounts with deterministic stacking and full audit trail.

## Installation

```bash
composer require yourvendor/user-discounts
```

## Configuration

Publish the configuration file:

```bash
php artisan vendor:publish --tag=user-discounts-config
```

Publish and run migrations:

```bash
php artisan vendor:publish --tag=user-discounts-migrations
php artisan migrate
```

## Usage

```php
use YourVendor\UserDiscounts\Facades\DiscountManager;

// Assign a discount to a user
DiscountManager::assign($userId, $discountId);

// Check eligibility
$eligible = DiscountManager::eligibleFor($userId, $discountId);

// Apply discounts to an amount
$finalAmount = DiscountManager::apply($userId, $originalAmount);

// Revoke a discount
DiscountManager::revoke($userId, $discountId);
```

## Features

- Deterministic discount stacking
- Usage cap enforcement
- Concurrency-safe application
- Full audit trail
- Event-driven architecture
- Configurable rounding and max percentage cap
