<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Product;
use App\Models\Image;

echo "═══════════════════════════════════════════\n";
echo "  FINAL IMAGE DISPLAY TEST\n";
echo "═══════════════════════════════════════════\n\n";

// Test 1: Storage Junction
echo "1. Storage Junction Test\n";
echo "   ----------------------\n";
$junctionExists = is_dir('public/storage');
$imagesAccessible = is_dir('public/storage/images');
echo "   Junction exists: " . ($junctionExists ? "✅ Yes" : "❌ No") . "\n";
echo "   Images accessible: " . ($imagesAccessible ? "✅ Yes" : "❌ No") . "\n\n";

// Test 2: Database Records
echo "2. Database Records Test\n";
echo "   ---------------------\n";
$totalImages = Image::count();
$totalProducts = Product::count();
$productsWithImages = Product::has('images')->count();
$productsWithPrimary = Product::whereNotNull('primary_image_id')->count();

echo "   Total images: {$totalImages}\n";
echo "   Total products: {$totalProducts}\n";
echo "   Products with images: {$productsWithImages}\n";
echo "   Products with primary: {$productsWithPrimary}\n\n";

// Test 3: Image Files
echo "3. Image Files Test\n";
echo "   ----------------\n";
$images = Image::take(5)->get();
$filesExist = 0;
$filesMissing = 0;

foreach ($images as $image) {
    $publicPath = public_path('storage/' . $image->path);
    if (file_exists($publicPath)) {
        $filesExist++;
    } else {
        $filesMissing++;
        echo "   ❌ Missing: {$image->path}\n";
    }
}

echo "   Files exist: {$filesExist}\n";
echo "   Files missing: {$filesMissing}\n\n";

// Test 4: Product with Images
echo "4. Product Display Test\n";
echo "   --------------------\n";
$product = Product::with(['primaryImage', 'images'])->has('images')->first();

if ($product) {
    echo "   Product: {$product->name}\n";
    echo "   SKU: {$product->sku}\n";
    echo "   Total images: " . $product->images->count() . "\n";
    
    if ($product->primaryImage) {
        echo "   ✅ Primary image set\n";
        echo "      Path: {$product->primaryImage->path}\n";
        echo "      URL: " . asset('storage/' . $product->primaryImage->path) . "\n";
        
        $primaryPath = public_path('storage/' . $product->primaryImage->path);
        echo "      File exists: " . (file_exists($primaryPath) ? "✅ Yes" : "❌ No") . "\n";
    } else {
        echo "   ❌ No primary image set\n";
    }
} else {
    echo "   ❌ No products with images found\n";
}

echo "\n";

// Test 5: URL Generation
echo "5. URL Generation Test\n";
echo "   -------------------\n";
if ($product && $product->primaryImage) {
    $path = $product->primaryImage->path;
    $url = asset('storage/' . $path);
    $publicPath = public_path('storage/' . $path);
    
    echo "   Database path: {$path}\n";
    echo "   Generated URL: {$url}\n";
    echo "   Public path: {$publicPath}\n";
    echo "   File exists: " . (file_exists($publicPath) ? "✅ Yes" : "❌ No") . "\n";
}

echo "\n";

// Final Summary
echo "═══════════════════════════════════════════\n";
echo "  SUMMARY\n";
echo "═══════════════════════════════════════════\n\n";

$allGood = $junctionExists && $imagesAccessible && $totalImages > 0 && $filesMissing === 0;

if ($allGood) {
    echo "✅ ALL TESTS PASSED!\n\n";
    echo "Images should now display correctly in:\n";
    echo "  • Products index page\n";
    echo "  • Product show page\n";
    echo "  • Image gallery\n";
    echo "  • Lightbox viewer\n\n";
    echo "Visit: http://localhost/task-a/products\n";
    echo "Test page: http://localhost/test-images.html\n";
} else {
    echo "❌ SOME TESTS FAILED\n\n";
    
    if (!$junctionExists) {
        echo "Fix: Run 'cmd /c mklink /J public\\storage storage\\app\\public'\n";
    }
    if ($totalImages === 0) {
        echo "Fix: Upload some images first\n";
    }
    if ($filesMissing > 0) {
        echo "Fix: Check file permissions on storage folder\n";
    }
}

echo "\n";
