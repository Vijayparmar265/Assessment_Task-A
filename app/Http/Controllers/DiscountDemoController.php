<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\DiscountActivity;
use YourVendor\UserDiscounts\Facades\DiscountManager;
use YourVendor\UserDiscounts\Models\Discount;
use YourVendor\UserDiscounts\Models\DiscountAudit;
use YourVendor\UserDiscounts\Models\UserDiscount;

class DiscountDemoController extends Controller
{
    /**
     * Display the discount demo page
     */
    public function index(Request $request)
    {
        // Auto-create sample discounts if none exist
        if (Discount::count() === 0) {
            $this->createSampleDiscountsData();
        }
        
        // Ensure we have users
        if (User::count() === 0) {
            // Create a default demo user
            User::create([
                'name' => 'Demo User',
                'email' => 'demo@example.com',
                'password' => bcrypt('password'),
            ]);
        }
        
        // Get selected user or default to first user
        $selectedUserId = $request->get('user_id', 1);
        $users = User::all();
        $selectedUser = User::find($selectedUserId) ?? $users->first();
        
        // If still no user (shouldn't happen), create one
        if (!$selectedUser) {
            $selectedUser = User::create([
                'name' => 'Demo User',
                'email' => 'demo@example.com',
                'password' => bcrypt('password'),
            ]);
            $users = User::all();
        }
        
        $discounts = Discount::all();
        $userDiscounts = UserDiscount::with('discount')->where('user_id', $selectedUser->id)->get();
        $audits = DiscountAudit::with('discount')->where('user_id', $selectedUser->id)->latest()->take(10)->get();
        $activities = DiscountActivity::with('user')->where('user_id', $selectedUser->id)->latest()->take(15)->get();
        
        return view('discount-demo', compact('discounts', 'userDiscounts', 'audits', 'users', 'selectedUser', 'activities'));
    }
    
    /**
     * Create sample discounts
     */
    public function createSamples()
    {
        // Clear existing data (database-agnostic approach)
        $driver = DB::getDriverName();
        
        if ($driver === 'mysql') {
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');
            DiscountAudit::truncate();
            UserDiscount::truncate();
            Discount::truncate();
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        } elseif ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = OFF;');
            DiscountAudit::query()->delete();
            UserDiscount::query()->delete();
            Discount::query()->delete();
            DB::statement('PRAGMA foreign_keys = ON;');
        } else {
            // For other databases, just delete in order
            DiscountAudit::query()->delete();
            UserDiscount::query()->delete();
            Discount::query()->delete();
        }
        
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
        
        return redirect()->route('discount.demo')->with('success', 'Sample discounts created!');
    }
    
    /**
     * Helper method to create sample discount data
     */
    protected function createSampleDiscountsData()
    {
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
    }
    
    /**
     * Assign discount to user
     */
    public function assign(Request $request)
    {
        $request->validate([
            'discount_id' => 'required|exists:discounts,id',
            'user_id' => 'required|exists:users,id',
        ]);
        
        $userId = $request->user_id;
        $discount = Discount::find($request->discount_id);
        
        DiscountManager::assign($userId, $request->discount_id);
        
        // Log activity
        DiscountActivity::log(
            $userId,
            'assigned',
            "Discount '{$discount->name}' assigned",
            ['discount_id' => $discount->id, 'discount_code' => $discount->code]
        );
        
        return redirect()->route('discount.demo', ['user_id' => $userId])
            ->with('success', 'Discount assigned successfully!');
    }
    
    /**
     * Revoke discount from user
     */
    public function revoke(Request $request)
    {
        $request->validate([
            'discount_id' => 'required|exists:discounts,id',
            'user_id' => 'required|exists:users,id',
        ]);
        
        $userId = $request->user_id;
        $discount = Discount::find($request->discount_id);
        
        DiscountManager::revoke($userId, $request->discount_id);
        
        // Log activity
        DiscountActivity::log(
            $userId,
            'revoked',
            "Discount '{$discount->name}' revoked",
            ['discount_id' => $discount->id, 'discount_code' => $discount->code]
        );
        
        return redirect()->route('discount.demo', ['user_id' => $userId])
            ->with('success', 'Discount revoked successfully! (Can be un-revoked)');
    }
    
    /**
     * Un-revoke (reactivate) a revoked discount
     */
    public function unrevokeDiscount(Request $request)
    {
        $request->validate([
            'discount_id' => 'required|exists:discounts,id',
            'user_id' => 'required|exists:users,id',
        ]);
        
        $userId = $request->user_id;
        $discount = Discount::find($request->discount_id);
        
        $userDiscount = UserDiscount::where('user_id', $userId)
            ->where('discount_id', $request->discount_id)
            ->first();
        
        if ($userDiscount && $userDiscount->revoked_at) {
            $userDiscount->update(['revoked_at' => null]);
            
            // Log activity
            DiscountActivity::log(
                $userId,
                'unrevoked',
                "Discount '{$discount->name}' reactivated",
                ['discount_id' => $discount->id, 'discount_code' => $discount->code]
            );
            
            return redirect()->route('discount.demo', ['user_id' => $userId])
                ->with('success', 'Discount reactivated successfully!');
        }
        
        return redirect()->route('discount.demo', ['user_id' => $userId])
            ->with('info', 'Discount was not revoked or does not exist.');
    }
    
    /**
     * Permanently remove (unassign) discount from user
     */
    public function unassign(Request $request)
    {
        $request->validate([
            'discount_id' => 'required|exists:discounts,id',
            'user_id' => 'required|exists:users,id',
        ]);
        
        $userId = $request->user_id;
        $discount = Discount::find($request->discount_id);
        
        $userDiscount = UserDiscount::where('user_id', $userId)
            ->where('discount_id', $request->discount_id)
            ->first();
        
        if ($userDiscount) {
            $userDiscount->delete();
            
            // Log activity
            DiscountActivity::log(
                $userId,
                'unassigned',
                "Discount '{$discount->name}' permanently removed",
                ['discount_id' => $discount->id, 'discount_code' => $discount->code]
            );
            
            return redirect()->route('discount.demo', ['user_id' => $userId])
                ->with('success', 'Discount permanently removed from user!');
        }
        
        return redirect()->route('discount.demo', ['user_id' => $userId])
            ->with('info', 'Discount was not assigned to this user.');
    }
    
    /**
     * Apply discounts to an amount
     */
    public function apply(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:0',
            'user_id' => 'required|exists:users,id',
        ]);
        
        $userId = $request->user_id;
        $originalAmount = $request->amount;
        $finalAmount = DiscountManager::apply($userId, $originalAmount);
        $savings = $originalAmount - $finalAmount;
        
        // Log activity
        DiscountActivity::log(
            $userId,
            'applied',
            "Applied discounts to amount $" . number_format($originalAmount, 2),
            [
                'original_amount' => $originalAmount,
                'final_amount' => $finalAmount,
                'savings' => $savings
            ]
        );
        
        return redirect()->route('discount.demo', ['user_id' => $userId])->with([
            'success' => 'Discounts applied!',
            'original_amount' => $originalAmount,
            'final_amount' => $finalAmount,
            'savings' => $savings,
        ]);
    }
    
    /**
     * Check eligibility
     */
    public function checkEligibility(Request $request)
    {
        $request->validate([
            'discount_id' => 'required|exists:discounts,id',
            'user_id' => 'required|exists:users,id',
        ]);
        
        $userId = $request->user_id;
        $discount = Discount::find($request->discount_id);
        $eligible = DiscountManager::eligibleFor($userId, $request->discount_id);
        
        $message = $eligible 
            ? 'User is eligible for this discount!' 
            : 'User is NOT eligible for this discount.';
        
        // Log activity
        DiscountActivity::log(
            $userId,
            'checked',
            "Checked eligibility for '{$discount->name}': " . ($eligible ? 'Eligible' : 'Not eligible'),
            ['discount_id' => $discount->id, 'eligible' => $eligible]
        );
        
        return redirect()->route('discount.demo', ['user_id' => $userId])->with('info', $message);
    }
}
