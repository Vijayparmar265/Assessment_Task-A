<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Storage;

class ImageHelper
{
    /**
     * Get the public URL for an image
     */
    public static function getImageUrl(?string $path, string $default = null): string
    {
        if (!$path) {
            return $default ?? asset('images/placeholder.png');
        }

        // Check if file exists
        if (Storage::disk('public')->exists($path)) {
            return asset('storage/' . $path);
        }

        // Fallback to default
        return $default ?? asset('images/placeholder.png');
    }

    /**
     * Check if image exists
     */
    public static function imageExists(?string $path): bool
    {
        if (!$path) {
            return false;
        }

        return Storage::disk('public')->exists($path);
    }

    /**
     * Get image size in human-readable format
     */
    public static function formatSize(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes . ' B';
        } elseif ($bytes < 1048576) {
            return number_format($bytes / 1024, 2) . ' KB';
        } else {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
    }
}
