<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Product extends Model
{
    protected $fillable = [
        'sku',
        'name',
        'description',
        'price',
        'stock_quantity',
        'primary_image_id',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'stock_quantity' => 'integer',
    ];

    /**
     * Get the primary image for this product
     */
    public function primaryImage(): BelongsTo
    {
        return $this->belongsTo(Image::class, 'primary_image_id');
    }

    /**
     * Get all images for this product
     * Note: imageable_type now stores image file type (jpeg, png), not model name
     */
    public function images(): HasMany
    {
        return $this->hasMany(Image::class, 'imageable_id');
    }

    /**
     * Get the primary image thumbnail (256px variant)
     */
    public function getThumbnailAttribute(): ?string
    {
        if ($this->primaryImage) {
            $thumbnail = Image::where('imageable_id', $this->id)
                ->where('variant_type', 'thumbnail_256')
                ->first();
            
            return $thumbnail ? asset('storage/' . $thumbnail->path) : null;
        }
        
        return null;
    }
}
