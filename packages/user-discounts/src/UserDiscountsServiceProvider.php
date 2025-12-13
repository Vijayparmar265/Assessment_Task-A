<?php

namespace YourVendor\UserDiscounts;

use Illuminate\Support\ServiceProvider;
use YourVendor\UserDiscounts\Services\DiscountManager;

class UserDiscountsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../config/user-discounts.php', 'user-discounts'
        );

        $this->app->singleton('discount-manager', function ($app) {
            return new DiscountManager();
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/user-discounts.php' => config_path('user-discounts.php'),
            ], 'user-discounts-config');

            $this->publishes([
                __DIR__.'/../database/migrations' => database_path('migrations'),
            ], 'user-discounts-migrations');
        }

        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
    }
}
