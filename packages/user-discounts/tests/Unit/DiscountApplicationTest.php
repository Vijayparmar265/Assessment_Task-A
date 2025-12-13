<?php

namespace YourVendor\UserDiscounts\Tests\Unit;

use YourVendor\UserDiscounts\Models\Discount;
use YourVendor\UserDiscounts\Models\UserDiscount;
use YourVendor\UserDiscounts\Services\DiscountManager;
use YourVendor\UserDiscounts\Tests\TestCase;

class DiscountApplicationTest extends TestCase
{
    protected DiscountManager $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->manager = new DiscountManager();
    }

    /** @test */
    public function it_applies_percentage_discount_correctly()
    {
        $discount = Discount::create([
            'code' => 'SAVE20',
            'name' => '20% Off',
            'type' => 'percentage',
            'value' => 20,
            'is_active' => true,
        ]);

        $this->manager->assign(1, $discount->id);

        $finalAmount = $this->manager->apply(1, 100.00);

        $this->assertEquals(80.00, $finalAmount);
    }

    /** @test */
    public function it_applies_fixed_discount_correctly()
    {
        $discount = Discount::create([
            'code' => 'SAVE10',
            'name' => '$10 Off',
            'type' => 'fixed',
            'value' => 10,
            'is_active' => true,
        ]);

        $this->manager->assign(1, $discount->id);

        $finalAmount = $this->manager->apply(1, 100.00);

        $this->assertEquals(90.00, $finalAmount);
    }

    /** @test */
    public function it_enforces_usage_cap()
    {
        $discount = Discount::create([
            'code' => 'LIMITED',
            'name' => 'Limited Use',
            'type' => 'percentage',
            'value' => 10,
            'is_active' => true,
            'usage_limit_per_user' => 2,
        ]);

        $this->manager->assign(1, $discount->id);

        // First application
        $amount1 = $this->manager->apply(1, 100.00);
        $this->assertEquals(90.00, $amount1);

        // Second application
        $amount2 = $this->manager->apply(1, 100.00);
        $this->assertEquals(90.00, $amount2);

        // Third application - should not apply discount
        $amount3 = $this->manager->apply(1, 100.00);
        $this->assertEquals(100.00, $amount3);

        // Verify usage count
        $userDiscount = UserDiscount::where('user_id', 1)
            ->where('discount_id', $discount->id)
            ->first();
        $this->assertEquals(2, $userDiscount->usage_count);
    }

    /** @test */
    public function it_stacks_discounts_deterministically()
    {
        config(['user-discounts.stacking_order' => 'percentage_first']);

        $percentageDiscount = Discount::create([
            'code' => 'PERCENT10',
            'name' => '10% Off',
            'type' => 'percentage',
            'value' => 10,
            'is_active' => true,
        ]);

        $fixedDiscount = Discount::create([
            'code' => 'FIXED5',
            'name' => '$5 Off',
            'type' => 'fixed',
            'value' => 5,
            'is_active' => true,
        ]);

        $this->manager->assign(1, $percentageDiscount->id);
        $this->manager->assign(1, $fixedDiscount->id);

        // 100 - 10% = 90, then 90 - 5 = 85
        $finalAmount = $this->manager->apply(1, 100.00);
        $this->assertEquals(85.00, $finalAmount);
    }

    /** @test */
    public function it_respects_max_percentage_cap()
    {
        config(['user-discounts.max_percentage_cap' => 50]);

        $discount1 = Discount::create([
            'code' => 'SAVE30',
            'name' => '30% Off',
            'type' => 'percentage',
            'value' => 30,
            'is_active' => true,
        ]);

        $discount2 = Discount::create([
            'code' => 'SAVE40',
            'name' => '40% Off',
            'type' => 'percentage',
            'value' => 40,
            'is_active' => true,
        ]);

        $this->manager->assign(1, $discount1->id);
        $this->manager->assign(1, $discount2->id);

        // Only first 30% should apply (total would be 70% which exceeds 50% cap)
        $finalAmount = $this->manager->apply(1, 100.00);
        $this->assertEquals(70.00, $finalAmount);
    }

    /** @test */
    public function it_ignores_expired_discounts()
    {
        $discount = Discount::create([
            'code' => 'EXPIRED',
            'name' => 'Expired Discount',
            'type' => 'percentage',
            'value' => 20,
            'is_active' => true,
            'expires_at' => now()->subDay(),
        ]);

        $this->manager->assign(1, $discount->id);

        $finalAmount = $this->manager->apply(1, 100.00);

        $this->assertEquals(100.00, $finalAmount);
    }

    /** @test */
    public function it_ignores_inactive_discounts()
    {
        $discount = Discount::create([
            'code' => 'INACTIVE',
            'name' => 'Inactive Discount',
            'type' => 'percentage',
            'value' => 20,
            'is_active' => false,
        ]);

        $this->manager->assign(1, $discount->id);

        $finalAmount = $this->manager->apply(1, 100.00);

        $this->assertEquals(100.00, $finalAmount);
    }

    /** @test */
    public function it_ignores_revoked_discounts()
    {
        $discount = Discount::create([
            'code' => 'REVOKED',
            'name' => 'Revoked Discount',
            'type' => 'percentage',
            'value' => 20,
            'is_active' => true,
        ]);

        $this->manager->assign(1, $discount->id);
        $this->manager->revoke(1, $discount->id);

        $finalAmount = $this->manager->apply(1, 100.00);

        $this->assertEquals(100.00, $finalAmount);
    }

    /** @test */
    public function it_rounds_amounts_correctly()
    {
        config(['user-discounts.rounding_mode' => 'half_up']);
        config(['user-discounts.rounding_precision' => 2]);

        $discount = Discount::create([
            'code' => 'SAVE15',
            'name' => '15% Off',
            'type' => 'percentage',
            'value' => 15,
            'is_active' => true,
        ]);

        $this->manager->assign(1, $discount->id);

        $finalAmount = $this->manager->apply(1, 99.99);

        // 99.99 * 0.85 = 84.9915, rounded to 84.99
        $this->assertEquals(84.99, $finalAmount);
    }

    /** @test */
    public function it_prevents_negative_amounts()
    {
        $discount = Discount::create([
            'code' => 'HUGE',
            'name' => 'Huge Discount',
            'type' => 'fixed',
            'value' => 150,
            'is_active' => true,
        ]);

        $this->manager->assign(1, $discount->id);

        $finalAmount = $this->manager->apply(1, 100.00);

        $this->assertEquals(0.00, $finalAmount);
    }
}
