<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Product;
use Illuminate\Support\Facades\DB;

echo "Checking Primary Images\n";
echo "=======================\n\n";

$products = Product::whereNotNull('primary_image_id')->get();

echo "Products with primary_image_id set: " . $products->count() . "\n\n";

foreach ($products as $product) {
    echo "---\n";
    echo "Product: {$product->name}\n";
    echo "SKU: {$product->sku}\n";
    echo "Primary Image ID: {$product->primary_image_id}\n";
    
    // Check if the image exists
    $image = DB::table('images')->where('id', $product->primary_image_id)->first();
    
    if ($image) {
        echo "✅ Image exists in database\n";
        echo "   Path: {$image->path}\n";
        echo "   Variant: {$image->variant}\n";
    } else {
        echo "❌ Image NOT found in database\n";
    }
    
    // Try loading via relationship
    $primaryImage = $product->primaryImage;
    if ($primaryImage) {
        echo "✅ Relationship loads correctly\n";
    } else {
        echo "❌ Relationship returns null\n";
    }
    
    echo "\n";
}

// Check products without primary image
$withoutPrimary = Product::whereNull('primary_image_id')->has('images')->get();
echo "\nProducts with images but NO primary_image_id: " . $withoutPrimary->count() . "\n";

foreach ($withoutPrimary as $product) {
    echo "  - {$product->name} (has " . $product->images->count() . " images)\n";
}

echo "\n✅ Check complete!\n";
