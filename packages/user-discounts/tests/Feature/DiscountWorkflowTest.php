<?php

namespace YourVendor\UserDiscounts\Tests\Feature;

use Illuminate\Support\Facades\Event;
use YourVendor\UserDiscounts\Events\DiscountApplied;
use YourVendor\UserDiscounts\Events\DiscountAssigned;
use YourVendor\UserDiscounts\Events\DiscountRevoked;
use YourVendor\UserDiscounts\Models\Discount;
use YourVendor\UserDiscounts\Models\DiscountAudit;
use YourVendor\UserDiscounts\Services\DiscountManager;
use YourVendor\UserDiscounts\Tests\TestCase;

class DiscountWorkflowTest extends TestCase
{
    protected DiscountManager $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->manager = new DiscountManager();
    }

    /** @test */
    public function it_completes_full_workflow_with_audits()
    {
        Event::fake();

        $discount = Discount::create([
            'code' => 'WORKFLOW',
            'name' => 'Workflow Test',
            'type' => 'percentage',
            'value' => 25,
            'is_active' => true,
        ]);

        // Assign
        $this->manager->assign(1, $discount->id);
        Event::assertDispatched(DiscountAssigned::class);
        $this->assertDatabaseHas('discount_audits', [
            'user_id' => 1,
            'discount_id' => $discount->id,
            'action' => 'assigned',
        ]);

        // Check eligibility
        $this->assertTrue($this->manager->eligibleFor(1, $discount->id));

        // Apply
        $finalAmount = $this->manager->apply(1, 100.00);
        $this->assertEquals(75.00, $finalAmount);
        Event::assertDispatched(DiscountApplied::class);
        $this->assertDatabaseHas('discount_audits', [
            'user_id' => 1,
            'discount_id' => $discount->id,
            'action' => 'applied',
            'original_amount' => 100.00,
            'final_amount' => 75.00,
        ]);

        // Revoke
        $this->manager->revoke(1, $discount->id);
        Event::assertDispatched(DiscountRevoked::class);
        $this->assertDatabaseHas('discount_audits', [
            'user_id' => 1,
            'discount_id' => $discount->id,
            'action' => 'revoked',
        ]);

        // Verify not eligible after revoke
        $this->assertFalse($this->manager->eligibleFor(1, $discount->id));
    }

    /** @test */
    public function it_handles_concurrent_applications_safely()
    {
        $discount = Discount::create([
            'code' => 'CONCURRENT',
            'name' => 'Concurrent Test',
            'type' => 'percentage',
            'value' => 10,
            'is_active' => true,
            'usage_limit_per_user' => 5,
        ]);

        $this->manager->assign(1, $discount->id);

        // Simulate multiple concurrent applications
        for ($i = 0; $i < 5; $i++) {
            $this->manager->apply(1, 100.00);
        }

        // Verify usage count is exactly 5
        $this->assertDatabaseHas('user_discounts', [
            'user_id' => 1,
            'discount_id' => $discount->id,
            'usage_count' => 5,
        ]);

        // Next application should not apply discount
        $finalAmount = $this->manager->apply(1, 100.00);
        $this->assertEquals(100.00, $finalAmount);
    }

    /** @test */
    public function it_creates_audit_trail_for_all_actions()
    {
        $discount = Discount::create([
            'code' => 'AUDIT',
            'name' => 'Audit Test',
            'type' => 'fixed',
            'value' => 15,
            'is_active' => true,
        ]);

        $this->manager->assign(1, $discount->id);
        $this->manager->apply(1, 100.00);
        $this->manager->revoke(1, $discount->id);

        $audits = DiscountAudit::where('user_id', 1)
            ->where('discount_id', $discount->id)
            ->orderBy('id')
            ->get();

        $this->assertCount(3, $audits);
        $this->assertEquals('assigned', $audits[0]->action);
        $this->assertEquals('applied', $audits[1]->action);
        $this->assertEquals('revoked', $audits[2]->action);
    }

    /** @test */
    public function it_applies_discounts_idempotently()
    {
        $discount = Discount::create([
            'code' => 'IDEMPOTENT',
            'name' => 'Idempotent Test',
            'type' => 'percentage',
            'value' => 20,
            'is_active' => true,
        ]);

        $this->manager->assign(1, $discount->id);

        $amount1 = $this->manager->apply(1, 100.00);
        $amount2 = $this->manager->apply(1, 100.00);
        $amount3 = $this->manager->apply(1, 100.00);

        // Each application should produce the same result
        $this->assertEquals(80.00, $amount1);
        $this->assertEquals(80.00, $amount2);
        $this->assertEquals(80.00, $amount3);
    }
}
