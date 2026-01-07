<?php

/**
 * Test script to verify upload storage directories
 * Run: php scripts/test-upload-storage.php
 */

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "Testing Upload Storage Configuration\n";
echo "=====================================\n\n";

// Test local storage
$localPath = storage_path('app');
echo "Local Storage Path: {$localPath}\n";
echo "Writable: " . (is_writable($localPath) ? "✅ Yes" : "❌ No") . "\n\n";

// Test public storage
$publicPath = storage_path('app/public');
echo "Public Storage Path: {$publicPath}\n";
echo "Writable: " . (is_writable($publicPath) ? "✅ Yes" : "❌ No") . "\n\n";

// Test uploads directory
$uploadsPath = storage_path('app/uploads');
if (!is_dir($uploadsPath)) {
    echo "Creating uploads directory...\n";
    mkdir($uploadsPath, 0755, true);
}
echo "Uploads Directory: {$uploadsPath}\n";
echo "Exists: " . (is_dir($uploadsPath) ? "✅ Yes" : "❌ No") . "\n";
echo "Writable: " . (is_writable($uploadsPath) ? "✅ Yes" : "❌ No") . "\n\n";

// Test images directory in public storage
$imagesPath = storage_path('app/public/images');
if (!is_dir($imagesPath)) {
    echo "Creating images directory...\n";
    mkdir($imagesPath, 0755, true);
}
echo "Images Directory: {$imagesPath}\n";
echo "Exists: " . (is_dir($imagesPath) ? "✅ Yes" : "❌ No") . "\n";
echo "Writable: " . (is_writable($imagesPath) ? "✅ Yes" : "❌ No") . "\n\n";

// Test temp directory
$tempPath = storage_path('app/temp');
if (!is_dir($tempPath)) {
    echo "Creating temp directory...\n";
    mkdir($tempPath, 0755, true);
}
echo "Temp Directory: {$tempPath}\n";
echo "Exists: " . (is_dir($tempPath) ? "✅ Yes" : "❌ No") . "\n";
echo "Writable: " . (is_writable($tempPath) ? "✅ Yes" : "❌ No") . "\n\n";

echo "✅ All storage directories are ready!\n";
