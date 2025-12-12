<?php

namespace App\Services;

use App\Models\Upload;
use App\Models\Image;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Intervention\Image\Laravel\Facades\Image as InterventionImage;

class ImageProcessingService
{
    private const IMAGE_STORAGE_PATH = 'images';
    private const STORAGE_DISK = 'public'; // Use public disk for web-accessible images
    
    // Variant configurations
    private const VARIANTS = [
        'thumbnail_256' => 256,
        'medium_512' => 512,
        'large_1024' => 1024,
    ];

    /**
     * Process uploaded image and generate all variants
     */
    public function processImage(
        Upload $upload,
        $imageable,
        bool $setAsPrimary = false
    ): array {
        if (!$upload->isComplete()) {
            throw new \RuntimeException("Upload is not complete");
        }

        if (!$this->isImageMimeType($upload->mime_type)) {
            throw new \InvalidArgumentException("File is not an image: {$upload->mime_type}");
        }

        // Source file is in public disk
        $sourceFile = Storage::disk(self::STORAGE_DISK)->path($upload->storage_path);
        
        if (!file_exists($sourceFile)) {
            throw new \RuntimeException("Source file not found: {$sourceFile}");
        }

        $images = [];

        // Store original image
        $originalImage = $this->storeOriginalImage($upload, $imageable, $sourceFile);
        $images[] = $originalImage;

        // Generate and store variants
        foreach (self::VARIANTS as $variantType => $maxDimension) {
            $variantImage = $this->generateVariant(
                $upload,
                $imageable,
                $sourceFile,
                $variantType,
                $maxDimension
            );
            $images[] = $variantImage;
        }

        // Set as primary image if requested
        if ($setAsPrimary && method_exists($imageable, 'update')) {
            $imageable->update(['primary_image_id' => $originalImage->id]);
            
            Log::info("Set primary image", [
                'imageable_type' => get_class($imageable),
                'imageable_id' => $imageable->id,
                'image_id' => $originalImage->id,
            ]);
        }

        Log::info("Image processing completed", [
            'upload_id' => $upload->id,
            'variants_generated' => count($images),
        ]);

        return $images;
    }

    /**
     * Store original image without modification
     */
    private function storeOriginalImage(Upload $upload, $imageable, string $sourceFile): Image
    {
        $imageInfo = getimagesize($sourceFile);
        
        $path = $this->getImagePath($imageable, $upload, 'original');
        
        // Copy original file (within public disk)
        Storage::disk(self::STORAGE_DISK)->copy($upload->storage_path, $path);

        // Extract image type from mime_type (e.g., "image/jpeg" -> "jpeg")
        $imageType = str_replace('image/', '', $upload->mime_type);

        return Image::create([
            'upload_id' => $upload->id,
            'imageable_type' => $imageType,  // Store image type (jpeg, png, gif)
            'imageable_id' => $imageable->id,
            'variant_type' => 'original',
            'path' => $path,
            'width' => $imageInfo[0] ?? null,
            'height' => $imageInfo[1] ?? null,
            'file_size' => filesize($sourceFile),
        ]);
    }

    /**
     * Generate a single variant
     */
    private function generateVariant(
        Upload $upload,
        $imageable,
        string $sourceFile,
        string $variantType,
        int $maxDimension
    ): Image {
        // Load image with Intervention
        $img = InterventionImage::read($sourceFile);

        // Get original dimensions
        $originalWidth = $img->width();
        $originalHeight = $img->height();

        // Calculate new dimensions maintaining aspect ratio
        [$newWidth, $newHeight] = $this->calculateDimensions(
            $originalWidth,
            $originalHeight,
            $maxDimension
        );

        // Resize maintaining aspect ratio
        $img->scale(width: $newWidth, height: $newHeight);

        // Generate path (in public disk)
        $path = $this->getImagePath($imageable, $upload, $variantType);
        $fullPath = Storage::disk(self::STORAGE_DISK)->path($path);

        // Ensure directory exists
        $directory = dirname($fullPath);
        if (!file_exists($directory)) {
            mkdir($directory, 0755, true);
        }

        // Save with optimization
        $img->save($fullPath, quality: 85);

        // Extract image type from mime_type (e.g., "image/jpeg" -> "jpeg")
        $imageType = str_replace('image/', '', $upload->mime_type);

        return Image::create([
            'upload_id' => $upload->id,
            'imageable_type' => $imageType,  // Store image type (jpeg, png, gif)
            'imageable_id' => $imageable->id,
            'variant_type' => $variantType,
            'path' => $path,
            'width' => $newWidth,
            'height' => $newHeight,
            'file_size' => filesize($fullPath),
        ]);
    }

    /**
     * Calculate new dimensions maintaining aspect ratio
     */
    private function calculateDimensions(int $width, int $height, int $maxDimension): array
    {
        // Already within bounds
        if ($width <= $maxDimension && $height <= $maxDimension) {
            return [$width, $height];
        }

        $aspectRatio = $width / $height;

        if ($width > $height) {
            // Landscape
            $newWidth = $maxDimension;
            $newHeight = (int) round($maxDimension / $aspectRatio);
        } else {
            // Portrait or square
            $newHeight = $maxDimension;
            $newWidth = (int) round($maxDimension * $aspectRatio);
        }

        return [$newWidth, $newHeight];
    }

    /**
     * Generate storage path for image
     */
    private function getImagePath($imageable, Upload $upload, string $variantType): string
    {
        $imageableType = class_basename(get_class($imageable));
        $imageableId = $imageable->id;
        $extension = pathinfo($upload->original_filename, PATHINFO_EXTENSION);

        return sprintf(
            '%s/%s/%s/%s/%s.%s',
            self::IMAGE_STORAGE_PATH,
            strtolower($imageableType),
            $imageableId,
            $variantType,
            $upload->uuid,
            $extension
        );
    }

    /**
     * Check if mime type is an image
     */
    private function isImageMimeType(string $mimeType): bool
    {
        return str_starts_with($mimeType, 'image/');
    }

    /**
     * Delete all variants for an imageable
     */
    public function deleteImages($imageable): void
    {
        $images = Image::where('imageable_type', get_class($imageable))
            ->where('imageable_id', $imageable->id)
            ->get();

        foreach ($images as $image) {
            // Delete file from public disk
            if (Storage::disk(self::STORAGE_DISK)->exists($image->path)) {
                Storage::disk(self::STORAGE_DISK)->delete($image->path);
            }

            // Delete record
            $image->delete();
        }

        Log::info("Deleted all images for imageable", [
            'imageable_type' => get_class($imageable),
            'imageable_id' => $imageable->id,
            'count' => $images->count(),
        ]);
    }

    /**
     * Set primary image for an entity (idempotent)
     */
    public function setPrimaryImage($imageable, Image $image): void
    {
        // Verify image belongs to this entity
        if ($image->imageable_type !== get_class($imageable) || 
            $image->imageable_id !== $imageable->id) {
            throw new \InvalidArgumentException("Image does not belong to this entity");
        }

        // Only set if different (idempotent)
        if ($imageable->primary_image_id === $image->id) {
            Log::info("Primary image already set, skipping", [
                'imageable_type' => get_class($imageable),
                'imageable_id' => $imageable->id,
                'image_id' => $image->id,
            ]);
            return;
        }

        $imageable->update(['primary_image_id' => $image->id]);

        Log::info("Updated primary image", [
            'imageable_type' => get_class($imageable),
            'imageable_id' => $imageable->id,
            'image_id' => $image->id,
        ]);
    }

    /**
     * Get all variants for an upload and entity
     */
    public function getVariants(Upload $upload, $imageable): array
    {
        return Image::where('upload_id', $upload->id)
            ->where('imageable_type', get_class($imageable))
            ->where('imageable_id', $imageable->id)
            ->get()
            ->keyBy('variant_type')
            ->toArray();
    }
}
