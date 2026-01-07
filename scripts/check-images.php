<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Image;
use App\Models\Product;
use Illuminate\Support\Facades\Storage;

echo "Checking Uploaded Images\n";
echo "========================\n\n";

$totalImages = Image::count();
echo "Total images in database: {$totalImages}\n\n";

if ($totalImages > 0) {
    echo "Recent images:\n";
    $images = Image::with('imageable')->latest()->take(5)->get();
    
    foreach ($images as $image) {
        echo "\n---\n";
        echo "ID: {$image->id}\n";
        echo "Path: {$image->path}\n";
        echo "Variant: {$image->variant}\n";
        echo "Dimensions: {$image->width}x{$image->height}\n";
        echo "Size: " . number_format($image->size / 1024, 2) . " KB\n";
        
        if ($image->imageable) {
            echo "Attached to: " . class_basename($image->imageable_type) . " #{$image->imageable_id}\n";
            if ($image->imageable instanceof Product) {
                echo "Product: {$image->imageable->name}\n";
            }
        }
        
        // Check if file exists
        $fullPath = Storage::disk('public')->path($image->path);
        $exists = file_exists($fullPath);
        echo "File exists: " . ($exists ? "✅ Yes" : "❌ No") . "\n";
        
        if ($exists) {
            echo "Full path: {$fullPath}\n";
            echo "URL: " . asset('storage/' . $image->path) . "\n";
        }
    }
}

echo "\n\nProducts with images:\n";
$products = Product::has('images')->with('primaryImage')->take(5)->get();

foreach ($products as $product) {
    echo "\n---\n";
    echo "Product: {$product->name} (SKU: {$product->sku})\n";
    echo "Total images: " . $product->images->count() . "\n";
    
    if ($product->primaryImage) {
        echo "Primary image: {$product->primaryImage->path}\n";
        $primaryPath = Storage::disk('public')->path($product->primaryImage->path);
        echo "Primary exists: " . (file_exists($primaryPath) ? "✅ Yes" : "❌ No") . "\n";
    } else {
        echo "Primary image: None set\n";
    }
}

echo "\n\n✅ Check complete!\n";
