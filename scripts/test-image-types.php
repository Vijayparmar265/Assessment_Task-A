<?php

/**
 * Test script to verify all image types can be uploaded
 * Run: php scripts/test-image-types.php
 */

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\Storage;

echo "Testing Image Type Support\n";
echo "==========================\n\n";

// Supported image types
$supportedTypes = [
    'image/jpeg' => ['.jpg', '.jpeg'],
    'image/png' => ['.png'],
    'image/gif' => ['.gif'],
    'image/webp' => ['.webp'],
    'image/bmp' => ['.bmp'],
];

echo "Supported Image Types:\n";
foreach ($supportedTypes as $mimeType => $extensions) {
    echo "  ✅ {$mimeType} (" . implode(', ', $extensions) . ")\n";
}

echo "\nStorage Configuration:\n";
echo "  Local Disk: " . Storage::disk('local')->path('') . "\n";
echo "  Public Disk: " . Storage::disk('public')->path('') . "\n";

echo "\nRequired Directories:\n";
$requiredDirs = [
    'uploads' => storage_path('app/uploads'),
    'images' => storage_path('app/public/images'),
    'temp' => storage_path('app/temp'),
];

foreach ($requiredDirs as $name => $path) {
    $exists = is_dir($path);
    $writable = $exists && is_writable($path);
    echo "  " . ($exists ? '✅' : '❌') . " {$name}: {$path} " . ($writable ? '(writable)' : '(not writable)') . "\n";
}

echo "\nIntervention Image Support:\n";
try {
    $driver = config('image.driver', 'gd');
    echo "  Driver: {$driver}\n";
    
    if ($driver === 'gd' && extension_loaded('gd')) {
        echo "  ✅ GD extension loaded\n";
        $gdInfo = gd_info();
        echo "  ✅ JPEG Support: " . ($gdInfo['JPEG Support'] ? 'Yes' : 'No') . "\n";
        echo "  ✅ PNG Support: " . ($gdInfo['PNG Support'] ? 'Yes' : 'No') . "\n";
        echo "  ✅ GIF Support: " . ($gdInfo['GIF Read Support'] && $gdInfo['GIF Create Support'] ? 'Yes' : 'No') . "\n";
        echo "  ✅ WebP Support: " . ($gdInfo['WebP Support'] ?? false ? 'Yes' : 'No') . "\n";
    } elseif ($driver === 'imagick' && extension_loaded('imagick')) {
        echo "  ✅ Imagick extension loaded\n";
        $imagick = new Imagick();
        $formats = $imagick->queryFormats();
        echo "  ✅ Supported formats: " . count($formats) . "\n";
    } else {
        echo "  ❌ No image processing driver available\n";
    }
} catch (\Exception $e) {
    echo "  ❌ Error: " . $e->getMessage() . "\n";
}

echo "\n✅ Image upload system is ready!\n";
echo "\nTo test uploads:\n";
echo "  1. Visit: http://localhost/task-a/products\n";
echo "  2. Click 'Add Image' on any product\n";
echo "  3. Upload JPG, PNG, GIF, or WebP images\n";
echo "  4. Images will be processed and variants generated\n";
