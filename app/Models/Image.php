<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Image extends Model
{
    protected $fillable = [
        'upload_id',
        'imageable_type',
        'imageable_id',
        'variant_type',
        'path',
        'width',
        'height',
        'file_size',
    ];

    protected $casts = [
        'width' => 'integer',
        'height' => 'integer',
        'file_size' => 'integer',
    ];

    /**
     * Get the parent upload record
     */
    public function upload(): BelongsTo
    {
        return $this->belongsTo(Upload::class);
    }

    /**
     * Get the product this image belongs to
     * Note: imageable_type now stores image file type (jpeg, png), not model name
     */
    public function product()
    {
        return $this->belongsTo(Product::class, 'imageable_id');
    }

    /**
     * Get the full URL for this image
     */
    public function getUrlAttribute(): string
    {
        return asset('storage/' . $this->path);
    }

    /**
     * Get human-readable variant name
     */
    public function getVariantNameAttribute(): string
    {
        return match($this->variant_type) {
            'original' => 'Original',
            'thumbnail_256' => 'Thumbnail (256px)',
            'medium_512' => 'Medium (512px)',
            'large_1024' => 'Large (1024px)',
            default => 'Unknown',
        };
    }

    /**
     * Scope to get only original images
     */
    public function scopeOriginal($query)
    {
        return $query->where('variant_type', 'original');
    }

    /**
     * Scope to get only thumbnails
     */
    public function scopeThumbnail($query)
    {
        return $query->where('variant_type', 'thumbnail_256');
    }

    /**
     * Scope to get medium-sized images
     */
    public function scopeMedium($query)
    {
        return $query->where('variant_type', 'medium_512');
    }

    /**
     * Scope to get large images
     */
    public function scopeLarge($query)
    {
        return $query->where('variant_type', 'large_1024');
    }
}
