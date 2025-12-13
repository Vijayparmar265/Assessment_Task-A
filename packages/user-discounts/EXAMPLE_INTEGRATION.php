<?php

/**
 * Example Integration of User Discounts Package
 * 
 * This file demonstrates how to integrate the User Discounts package
 * into a Laravel application for an e-commerce checkout flow.
 */

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use YourVendor\UserDiscounts\Facades\DiscountManager;
use YourVendor\UserDiscounts\Models\Discount;

class CheckoutController extends Controller
{
    /**
     * Example 1: Apply discounts during checkout
     */
    public function calculateTotal(Request $request)
    {
        $userId = auth()->id();
        $cartTotal = $this->getCartTotal(); // e.g., 250.00
        
        // Apply all eligible discounts
        $finalTotal = DiscountManager::apply($userId, $cartTotal);
        
        return response()->json([
            'original_total' => $cartTotal,
            'final_total' => $finalTotal,
            'savings' => $cartTotal - $finalTotal,
        ]);
    }
    
    /**
     * Example 2: Assign welcome discount to new users
     */
    public function assignWelcomeDiscount($userId)
    {
        $welcomeDiscount = Discount::where('code', 'WELCOME10')->first();
        
        if ($welcomeDiscount) {
            DiscountManager::assign($userId, $welcomeDiscount->id);
        }
    }
    
    /**
     * Example 3: Check discount eligibility before showing to user
     */
    public function getAvailableDiscounts()
    {
        $userId = auth()->id();
        
        $discounts = Discount::where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('expires_at')
                      ->orWhere('expires_at', '>', now());
            })
            ->get()
            ->filter(function ($discount) use ($userId) {
                return DiscountManager::eligibleFor($userId, $discount->id);
            });
        
        return response()->json($discounts);
    }
    
    /**
     * Example 4: Admin assigns promotional discount to user
     */
    public function assignPromotionalDiscount(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'discount_code' => 'required|exists:discounts,code',
        ]);
        
        $discount = Discount::where('code', $request->discount_code)->first();
        
        DiscountManager::assign($request->user_id, $discount->id);
        
        return response()->json([
            'message' => 'Discount assigned successfully',
        ]);
    }
    
    /**
     * Example 5: Revoke discount (e.g., user violated terms)
     */
    public function revokeDiscount(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'discount_id' => 'required|exists:discounts,id',
        ]);
        
        $revoked = DiscountManager::revoke($request->user_id, $request->discount_id);
        
        return response()->json([
            'success' => $revoked,
            'message' => $revoked ? 'Discount revoked' : 'Discount not found or already revoked',
        ]);
    }
    
    /**
     * Example 6: Get user's discount history
     */
    public function getDiscountHistory()
    {
        $userId = auth()->id();
        
        $history = \YourVendor\UserDiscounts\Models\DiscountAudit::where('user_id', $userId)
            ->with('discount')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($audit) {
                return [
                    'action' => $audit->action,
                    'discount_code' => $audit->discount->code,
                    'discount_name' => $audit->discount->name,
                    'original_amount' => $audit->original_amount,
                    'final_amount' => $audit->final_amount,
                    'savings' => $audit->discount_amount,
                    'date' => $audit->created_at->format('Y-m-d H:i:s'),
                ];
            });
        
        return response()->json($history);
    }
    
    /**
     * Example 7: Create a flash sale discount
     */
    public function createFlashSale()
    {
        $discount = Discount::create([
            'code' => 'FLASH24',
            'name' => '24 Hour Flash Sale - 30% Off',
            'description' => 'Limited time offer!',
            'type' => 'percentage',
            'value' => 30,
            'is_active' => true,
            'starts_at' => now(),
            'expires_at' => now()->addHours(24),
            'usage_limit_per_user' => 1,
        ]);
        
        // Assign to all active users
        $users = \App\Models\User::where('is_active', true)->get();
        
        foreach ($users as $user) {
            DiscountManager::assign($user->id, $discount->id);
        }
        
        return response()->json([
            'message' => 'Flash sale created and assigned to ' . $users->count() . ' users',
            'discount' => $discount,
        ]);
    }
    
    /**
     * Example 8: Loyalty program - assign discount based on order count
     */
    public function checkLoyaltyDiscount($userId)
    {
        $orderCount = \App\Models\Order::where('user_id', $userId)->count();
        
        if ($orderCount >= 10) {
            $vipDiscount = Discount::where('code', 'VIP15')->first();
            if ($vipDiscount && !DiscountManager::eligibleFor($userId, $vipDiscount->id)) {
                DiscountManager::assign($userId, $vipDiscount->id);
            }
        }
    }
    
    /**
     * Example 9: Preview discount without applying
     */
    public function previewDiscount(Request $request)
    {
        $userId = auth()->id();
        $amount = $request->input('amount', 100);
        
        // Get all eligible discounts
        $userDiscounts = \YourVendor\UserDiscounts\Models\UserDiscount::with('discount')
            ->where('user_id', $userId)
            ->whereNull('revoked_at')
            ->get()
            ->filter(function ($ud) {
                return $ud->discount->isValid() && !$ud->hasReachedUsageLimit();
            });
        
        $preview = [
            'original_amount' => $amount,
            'discounts' => [],
            'final_amount' => $amount,
        ];
        
        $tempAmount = $amount;
        foreach ($userDiscounts as $userDiscount) {
            $discount = $userDiscount->discount;
            $beforeAmount = $tempAmount;
            
            if ($discount->type === 'percentage') {
                $tempAmount = $tempAmount * (1 - ($discount->value / 100));
            } else {
                $tempAmount = max(0, $tempAmount - $discount->value);
            }
            
            $preview['discounts'][] = [
                'code' => $discount->code,
                'name' => $discount->name,
                'type' => $discount->type,
                'value' => $discount->value,
                'savings' => $beforeAmount - $tempAmount,
            ];
        }
        
        $preview['final_amount'] = round($tempAmount, 2);
        $preview['total_savings'] = $amount - $preview['final_amount'];
        
        return response()->json($preview);
    }
    
    /**
     * Helper method to get cart total
     */
    private function getCartTotal()
    {
        // Implementation depends on your cart system
        return 250.00;
    }
}

/**
 * Example Event Listener
 */
namespace App\Listeners;

use YourVendor\UserDiscounts\Events\DiscountApplied;
use Illuminate\Support\Facades\Log;

class LogDiscountApplication
{
    public function handle(DiscountApplied $event)
    {
        Log::info('Discount applied', [
            'user_id' => $event->userId,
            'original_amount' => $event->originalAmount,
            'final_amount' => $event->finalAmount,
            'savings' => $event->originalAmount - $event->finalAmount,
            'discounts' => $event->appliedDiscounts,
        ]);
    }
}

/**
 * Example Artisan Command
 */
namespace App\Console\Commands;

use Illuminate\Console\Command;
use YourVendor\UserDiscounts\Models\Discount;
use YourVendor\UserDiscounts\Facades\DiscountManager;

class AssignBirthdayDiscounts extends Command
{
    protected $signature = 'discounts:birthday';
    protected $description = 'Assign birthday discounts to users';
    
    public function handle()
    {
        $birthdayDiscount = Discount::where('code', 'BIRTHDAY')->first();
        
        if (!$birthdayDiscount) {
            $this->error('Birthday discount not found');
            return 1;
        }
        
        // Find users with birthday today
        $users = \App\Models\User::whereMonth('birth_date', now()->month)
            ->whereDay('birth_date', now()->day)
            ->get();
        
        foreach ($users as $user) {
            DiscountManager::assign($user->id, $birthdayDiscount->id);
            $this->info("Assigned birthday discount to user {$user->id}");
        }
        
        $this->info("Assigned birthday discounts to {$users->count()} users");
        return 0;
    }
}

/**
 * Example API Routes
 */
// In routes/api.php

/*
Route::middleware('auth:sanctum')->group(function () {
    // User endpoints
    Route::get('/discounts/available', [CheckoutController::class, 'getAvailableDiscounts']);
    Route::get('/discounts/history', [CheckoutController::class, 'getDiscountHistory']);
    Route::post('/checkout/calculate', [CheckoutController::class, 'calculateTotal']);
    Route::post('/discounts/preview', [CheckoutController::class, 'previewDiscount']);
    
    // Admin endpoints
    Route::middleware('admin')->group(function () {
        Route::post('/admin/discounts/assign', [CheckoutController::class, 'assignPromotionalDiscount']);
        Route::post('/admin/discounts/revoke', [CheckoutController::class, 'revokeDiscount']);
        Route::post('/admin/discounts/flash-sale', [CheckoutController::class, 'createFlashSale']);
    });
});
*/
