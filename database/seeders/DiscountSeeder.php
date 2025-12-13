<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use YourVendor\UserDiscounts\Models\Discount;

class DiscountSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Clear existing discounts
        Discount::query()->delete();

        // Create sample discounts
        Discount::create([
            'code' => 'SAVE20',
            'name' => '20% Off',
            'description' => 'Get 20% off your purchase',
            'type' => 'percentage',
            'value' => 20,
            'is_active' => true,
            'usage_limit_per_user' => 5,
        ]);

        Discount::create([
            'code' => 'FIXED10',
            'name' => '$10 Off',
            'description' => 'Save $10 on your order',
            'type' => 'fixed',
            'value' => 10,
            'is_active' => true,
            'usage_limit_per_user' => 3,
        ]);

        Discount::create([
            'code' => 'VIP15',
            'name' => 'VIP 15% Discount',
            'description' => 'Exclusive VIP discount',
            'type' => 'percentage',
            'value' => 15,
            'is_active' => true,
        ]);

        Discount::create([
            'code' => 'EXPIRED',
            'name' => 'Expired Discount',
            'description' => 'This discount has expired',
            'type' => 'percentage',
            'value' => 50,
            'is_active' => true,
            'expires_at' => now()->subDay(),
        ]);

        $this->command->info('Sample discounts created successfully!');
    }
}
