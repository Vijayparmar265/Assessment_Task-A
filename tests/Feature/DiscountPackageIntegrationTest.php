<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use YourVendor\UserDiscounts\Facades\DiscountManager;
use YourVendor\UserDiscounts\Models\Discount;
use YourVendor\UserDiscounts\Models\DiscountAudit;
use YourVendor\UserDiscounts\Models\UserDiscount;

class DiscountPackageIntegrationTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_can_create_and_assign_discounts()
    {
        $discount = Discount::create([
            'code' => 'TEST20',
            'name' => 'Test 20% Off',
            'type' => 'percentage',
            'value' => 20,
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('discounts', [
            'code' => 'TEST20',
            'value' => 20,
        ]);

        DiscountManager::assign(1, $discount->id);

        $this->assertDatabaseHas('user_discounts', [
            'user_id' => 1,
            'discount_id' => $discount->id,
        ]);
    }

    /** @test */
    public function it_applies_discounts_correctly()
    {
        $discount = Discount::create([
            'code' => 'SAVE25',
            'name' => '25% Off',
            'type' => 'percentage',
            'value' => 25,
            'is_active' => true,
        ]);

        DiscountManager::assign(1, $discount->id);

        $finalAmount = DiscountManager::apply(1, 100.00);

        $this->assertEquals(75.00, $finalAmount);
    }

    /** @test */
    public function it_creates_audit_trail()
    {
        $discount = Discount::create([
            'code' => 'AUDIT',
            'name' => 'Audit Test',
            'type' => 'fixed',
            'value' => 10,
            'is_active' => true,
        ]);

        DiscountManager::assign(1, $discount->id);
        DiscountManager::apply(1, 100.00);

        $this->assertDatabaseHas('discount_audits', [
            'user_id' => 1,
            'discount_id' => $discount->id,
            'action' => 'assigned',
        ]);

        $this->assertDatabaseHas('discount_audits', [
            'user_id' => 1,
            'discount_id' => $discount->id,
            'action' => 'applied',
        ]);
    }

    /** @test */
    public function it_can_revoke_discounts()
    {
        $discount = Discount::create([
            'code' => 'REVOKE',
            'name' => 'Revoke Test',
            'type' => 'percentage',
            'value' => 15,
            'is_active' => true,
        ]);

        DiscountManager::assign(1, $discount->id);
        DiscountManager::revoke(1, $discount->id);

        $userDiscount = UserDiscount::where('user_id', 1)
            ->where('discount_id', $discount->id)
            ->first();

        $this->assertNotNull($userDiscount->revoked_at);
    }

    /** @test */
    public function demo_page_loads_successfully()
    {
        $response = $this->get(route('discount.demo'));

        $response->assertStatus(200);
        $response->assertSee('User Discounts Package Demo');
    }

    /** @test */
    public function can_create_sample_discounts_via_web()
    {
        $response = $this->post(route('discount.create-samples'));

        $response->assertRedirect(route('discount.demo'));
        $this->assertDatabaseHas('discounts', ['code' => 'SAVE20']);
        $this->assertDatabaseHas('discounts', ['code' => 'FIXED10']);
    }

    /** @test */
    public function can_assign_discount_via_web()
    {
        $user = \App\Models\User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);

        $discount = Discount::create([
            'code' => 'WEB',
            'name' => 'Web Test',
            'type' => 'percentage',
            'value' => 10,
            'is_active' => true,
        ]);

        $response = $this->post(route('discount.assign'), [
            'user_id' => $user->id,
            'discount_id' => $discount->id,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('user_discounts', [
            'user_id' => $user->id,
            'discount_id' => $discount->id,
        ]);
    }

    /** @test */
    public function can_apply_discount_via_web()
    {
        $user = \App\Models\User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);

        $discount = Discount::create([
            'code' => 'APPLY',
            'name' => 'Apply Test',
            'type' => 'percentage',
            'value' => 20,
            'is_active' => true,
        ]);

        DiscountManager::assign($user->id, $discount->id);

        $response = $this->post(route('discount.apply'), [
            'user_id' => $user->id,
            'amount' => 100,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('final_amount', 80.00);
    }
}
