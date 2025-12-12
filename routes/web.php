<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Web\ProductWebController;
use App\Http\Controllers\Web\ImportWebController;

// Home - redirect to dashboard
Route::get('/', function () {
    return redirect()->route('task-dashboard');
});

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