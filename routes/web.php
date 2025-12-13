<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Web\ProductWebController;
use App\Http\Controllers\Web\ImportWebController;
use App\Http\Controllers\DiscountDemoController;

// Home - Tasks Dashboard
Route::get('/', function () {
    return view('welcome-tasks');
})->name('home');

// Task A - Dashboard and Features
Route::prefix('task-a')->group(function () {
    // Dashboard
    Route::get('/dashboard', [ImportWebController::class, 'dashboard'])->name('task-dashboard');
    
    // Products
    Route::get('/products', [ProductWebController::class, 'index'])->name('products.index');
    Route::get('/products/{id}', [ProductWebController::class, 'show'])->name('products.show');
    Route::get('/products/{id}/edit', [ProductWebController::class, 'edit'])->name('products.edit');
    Route::get('/products/{id}/upload-image', [ProductWebController::class, 'uploadImage'])->name('products.upload-image');
    Route::post('/products/{id}/set-primary-image', [ProductWebController::class, 'setPrimaryImage'])->name('products.set-primary-image');
    
    // Import
    Route::get('/import', [ImportWebController::class, 'index'])->name('import.index');
    Route::post('/import/validate', [ImportWebController::class, 'validateCsv'])->name('import.validate');
    Route::post('/import', [ImportWebController::class, 'import'])->name('import.import');
    Route::get('/import/history', [ImportWebController::class, 'history'])->name('import.history');
    Route::get('/import/{id}', [ImportWebController::class, 'show'])->name('import.show');
    Route::get('/import/{id}/status', [ImportWebController::class, 'status'])->name('import.status');
    
    // Upload endpoints
    Route::post('/uploads/initialize', [ProductWebController::class, 'initializeUpload'])->name('uploads.initialize');
    Route::post('/uploads/{uuid}/chunk', [ProductWebController::class, 'uploadChunk'])->name('uploads.chunk');
    Route::post('/uploads/{uuid}/complete', [ProductWebController::class, 'completeUpload'])->name('uploads.complete');
});

// Task B - User Discounts Package Demo
Route::prefix('task-b')->group(function () {
    Route::get('/discount-demo', [DiscountDemoController::class, 'index'])->name('discount.demo');
    Route::post('/discount-demo/create-samples', [DiscountDemoController::class, 'createSamples'])->name('discount.create-samples');
    
    // POST routes for actions
    Route::post('/discount-demo/assign', [DiscountDemoController::class, 'assign'])->name('discount.assign');
    Route::post('/discount-demo/revoke', [DiscountDemoController::class, 'revoke'])->name('discount.revoke');
    Route::post('/discount-demo/unrevoke', [DiscountDemoController::class, 'unrevokeDiscount'])->name('discount.unrevoke');
    Route::post('/discount-demo/unassign', [DiscountDemoController::class, 'unassign'])->name('discount.unassign');
    Route::post('/discount-demo/apply', [DiscountDemoController::class, 'apply'])->name('discount.apply');
    Route::post('/discount-demo/check-eligibility', [DiscountDemoController::class, 'checkEligibility'])->name('discount.check-eligibility');
    
    // Redirect GET requests to demo page (prevents errors when accessing POST routes directly)
    Route::get('/discount-demo/{any}', function () {
        return redirect()->route('discount.demo')->with('info', 'Please use the buttons on the page to perform actions.');
    })->where('any', '.*');
});