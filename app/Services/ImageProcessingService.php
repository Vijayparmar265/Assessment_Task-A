<?php

namespace App\Services;

use App\Models\Image;
use App\Models\Product;
use App\Models\Upload;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Laravel\Facades\Image as InterventionImage;

class ImageProcessingService
{
    private const VARIANTS = [256, 512, 1024];

    public function processImage(Upload $upload, $imageable, bool $setPrimary = false): array
    {
        if (!$upload->isComplete()) {
            throw new \RuntimeException('Upload is not completed');
        }

        $uploadPath = $upload->storage_path ?? "uploads/{$upload->uuid}/{$upload->original_filename}";
        $fullPath = Storage::disk('local')->path($uploadPath);

        if (!file_exists($fullPath)) {
            throw new \RuntimeException("Upload file not found at: {$fullPath}");
        }

        // Check if this upload is already attached to this imageable
        $existingImage = Image::where('upload_id', $upload->id)
            ->where('imageable_type', get_class($imageable))
            ->where('imageable_id', $imageable->id)
            ->where('variant', 'original')
            ->first();

        if ($existingImage) {
            // Idempotent: already attached, return existing images
            return $this->getImageableImages($upload, $imageable);
        }

        $images = [];

        DB::transaction(function () use ($upload, $imageable, $fullPath, &$images, $setPrimary) {
            // Store original
            $originalImage = InterventionImage::read($fullPath);
            $originalPath = $this->storeImage($originalImage, $upload, 'original');
            
            $images[] = Image::create([
                'upload_id' => $upload->id,
                'imageable_type' => get_class($imageable),
                'imageable_id' => $imageable->id,
                'variant' => 'original',
                'variant_type' => 'original',
                'path' => $originalPath,
                'width' => $originalImage->width(),
                'height' => $originalImage->height(),
                'size' => Storage::disk('public')->size($originalPath),
                'file_size' => Storage::disk('public')->size($originalPath),
            ]);

            // Generate variants
            foreach (self::VARIANTS as $size) {
                $variant = $this->generateVariant($originalImage, $size);
                $variantPath = $this->storeImage($variant, $upload, (string) $size);
                
                $fileSize = Storage::disk('public')->size($variantPath);
                
                $images[] = Image::create([
                    'upload_id' => $upload->id,
                    'imageable_type' => get_class($imageable),
                    'imageable_id' => $imageable->id,
                    'variant' => (string) $size,
                    'variant_type' => (string) $size,
                    'path' => $variantPath,
                    'width' => $variant->width(),
                    'height' => $variant->height(),
                    'size' => $fileSize,
                    'file_size' => $fileSize,
                ]);
            }

            // Set as primary if requested or if imageable has no primary image (for products)
            if ($setPrimary || (method_exists($imageable, 'getPrimaryImageIdAttribute') && !$imageable->primary_image_id)) {
                if (method_exists($imageable, 'update')) {
                    $imageable->update(['primary_image_id' => $images[0]->id]);
                }
            }
        });

        return $images;
    }

    public function setPrimaryImage($imageable, Image $image): void
    {
        if (method_exists($imageable, 'update')) {
            $imageable->update(['primary_image_id' => $image->id]);
        }
    }

    private function getImageableImages(Upload $upload, $imageable): array
    {
        return Image::where('upload_id', $upload->id)
            ->where('imageable_type', get_class($imageable))
            ->where('imageable_id', $imageable->id)
            ->get()
            ->all();
    }

    public function processUpload(Upload $upload, Product $product, bool $setPrimary = false): array
    {
        if (!$upload->isComplete()) {
            throw new \RuntimeException('Upload is not completed');
        }

        $uploadPath = $upload->storage_path ?? "uploads/{$upload->uuid}/{$upload->original_filename}";
        $fullPath = Storage::disk('local')->path($uploadPath);

        // Check if this upload is already attached to this product
        $existingImage = Image::where('upload_id', $upload->id)
            ->where('imageable_type', Product::class)
            ->where('imageable_id', $product->id)
            ->where('variant', 'original')
            ->first();

        if ($existingImage) {
            // Idempotent: already attached, return existing images
            return $this->getProductImages($upload, $product);
        }

        $images = [];

        DB::transaction(function () use ($upload, $product, $fullPath, &$images, $setPrimary) {
            // Store original
            $originalImage = InterventionImage::read($fullPath);
            $originalPath = $this->storeImage($originalImage, $upload, 'original');
            
            $images[] = Image::create([
                'upload_id' => $upload->id,
                'imageable_type' => Product::class,
                'imageable_id' => $product->id,
                'variant' => 'original',
                'variant_type' => 'original',
                'path' => $originalPath,
                'width' => $originalImage->width(),
                'height' => $originalImage->height(),
                'size' => Storage::disk('public')->size($originalPath),
                'file_size' => Storage::disk('public')->size($originalPath),
            ]);

            // Generate variants
            foreach (self::VARIANTS as $size) {
                $variant = $this->generateVariant($originalImage, $size);
                $variantPath = $this->storeImage($variant, $upload, (string) $size);
                
                $fileSize = Storage::disk('public')->size($variantPath);
                
                $images[] = Image::create([
                    'upload_id' => $upload->id,
                    'imageable_type' => Product::class,
                    'imageable_id' => $product->id,
                    'variant' => (string) $size,
                    'variant_type' => (string) $size,
                    'path' => $variantPath,
                    'width' => $variant->width(),
                    'height' => $variant->height(),
                    'size' => $fileSize,
                    'file_size' => $fileSize,
                ]);
            }

            // Set as primary if requested or if product has no primary image
            if ($setPrimary || !$product->primary_image_id) {
                $product->update(['primary_image_id' => $images[0]->id]);
            }
        });

        return $images;
    }

    private function generateVariant($image, int $maxSize)
    {
        $width = $image->width();
        $height = $image->height();

        // Maintain aspect ratio
        if ($width > $height) {
            $newWidth = min($width, $maxSize);
            $newHeight = (int) ($height * ($newWidth / $width));
        } else {
            $newHeight = min($height, $maxSize);
            $newWidth = (int) ($width * ($newHeight / $height));
        }

        return $image->scale($newWidth, $newHeight);
    }

    private function storeImage($image, Upload $upload, string $variant): string
    {
        $filename = pathinfo($upload->original_filename, PATHINFO_FILENAME);
        $extension = pathinfo($upload->original_filename, PATHINFO_EXTENSION);
        $path = "images/{$upload->uuid}/{$filename}_{$variant}.{$extension}";

        // Ensure directory exists
        $directory = dirname($path);
        if (!Storage::disk('public')->exists($directory)) {
            Storage::disk('public')->makeDirectory($directory);
        }

        Storage::disk('public')->put($path, (string) $image->encode());

        return $path;
    }

    private function getProductImages(Upload $upload, Product $product): array
    {
        return Image::where('upload_id', $upload->id)
            ->where('imageable_type', Product::class)
            ->where('imageable_id', $product->id)
            ->get()
            ->all();
    }

    public function attachImageFromCsv(string $imageUrl, Product $product): ?array
    {
        // For CSV imports with image URLs, download and process
        // This is a simplified version - in production you'd want to handle this asynchronously
        try {
            $content = file_get_contents($imageUrl);
            $filename = basename(parse_url($imageUrl, PHP_URL_PATH));
            
            $tempPath = storage_path("app/temp/{$filename}");
            file_put_contents($tempPath, $content);

            $uuid = \Illuminate\Support\Str::uuid()->toString();
            $fileSize = filesize($tempPath);

            $upload = Upload::create([
                'uuid' => $uuid,
                'original_filename' => $filename,
                'mime_type' => mime_content_type($tempPath),
                'total_size' => $fileSize,
                'chunk_size' => $fileSize,
                'total_chunks' => 1,
                'uploaded_chunks' => [0],
                'checksum' => hash_file('sha256', $tempPath),
                'status' => 'completed',
            ]);

            // Move to uploads directory
            $uploadPath = "uploads/{$upload->uuid}/{$filename}";
            Storage::disk('local')->put($uploadPath, file_get_contents($tempPath));
            unlink($tempPath);

            $upload->update(['storage_path' => $uploadPath]);

            return $this->processUpload($upload, $product, true);
        } catch (\Exception $e) {
            return null;
        }
    }
}
