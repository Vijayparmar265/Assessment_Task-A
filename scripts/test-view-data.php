<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Product;

echo "Testing View Data\n";
echo "=================\n\n";

// Simulate what the controller does
$products = Product::with(['primaryImage'])
    ->orderBy('created_at', 'desc')
    ->take(5)
    ->get();

echo "Products loaded: " . $products->count() . "\n\n";

foreach ($products as $product) {
    echo "---\n";
    echo "Product: {$product->name}\n";
    echo "SKU: {$product->sku}\n";
    echo "Primary Image ID: " . ($product->primary_image_id ?? 'NULL') . "\n";
    
    if ($product->primaryImage) {
        echo "✅ primaryImage loaded\n";
        echo "   ID: {$product->primaryImage->id}\n";
        echo "   Path: {$product->primaryImage->path}\n";
        echo "   URL: " . asset('storage/' . $product->primaryImage->path) . "\n";
    } else {
        echo "❌ primaryImage is NULL\n";
        
        // Check if product has images
        $imageCount = $product->images()->count();
        echo "   Total images: {$imageCount}\n";
        
        if ($imageCount > 0) {
            $firstImage = $product->images()->first();
            echo "   First image path: {$firstImage->path}\n";
        }
    }
    
    echo "\n";
}

echo "✅ Test complete!\n";
