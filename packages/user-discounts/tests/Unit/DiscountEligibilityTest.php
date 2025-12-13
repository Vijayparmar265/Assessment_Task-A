<?php

namespace YourVendor\UserDiscounts\Tests\Unit;

use YourVendor\UserDiscounts\Models\Discount;
use YourVendor\UserDiscounts\Services\DiscountManager;
use YourVendor\UserDiscounts\Tests\TestCase;

class DiscountEligibilityTest extends TestCase
{
    protected DiscountManager $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->manager = new DiscountManager();
    }

    /** @test */
    public function it_checks_eligibility_for_assigned_discount()
    {
        $discount = Discount::create([
            'code' => 'TEST',
            'name' => 'Test Discount',
            'type' => 'percentage',
            'value' => 10,
            'is_active' => true,
        ]);

        $this->manager->assign(1, $discount->id);

        $this->assertTrue($this->manager->eligibleFor(1, $discount->id));
    }

    /** @test */
    public function it_returns_false_for_unassigned_discount()
    {
        $discount = Discount::create([
            'code' => 'TEST',
            'name' => 'Test Discount',
            'type' => 'percentage',
            'value' => 10,
            'is_active' => true,
        ]);

        $this->assertFalse($this->manager->eligibleFor(1, $discount->id));
    }

    /** @test */
    public function it_returns_false_for_revoked_discount()
    {
        $discount = Discount::create([
            'code' => 'TEST',
            'name' => 'Test Discount',
            'type' => 'percentage',
            'value' => 10,
            'is_active' => true,
        ]);

        $this->manager->assign(1, $discount->id);
        $this->manager->revoke(1, $discount->id);

        $this->assertFalse($this->manager->eligibleFor(1, $discount->id));
    }

    /** @test */
    public function it_returns_false_when_usage_limit_reached()
    {
        $discount = Discount::create([
            'code' => 'LIMITED',
            'name' => 'Limited Discount',
            'type' => 'percentage',
            'value' => 10,
            'is_active' => true,
            'usage_limit_per_user' => 1,
        ]);

        $this->manager->assign(1, $discount->id);
        $this->manager->apply(1, 100.00);

        $this->assertFalse($this->manager->eligibleFor(1, $discount->id));
    }
}
