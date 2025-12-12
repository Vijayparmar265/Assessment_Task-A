<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Str;

class Upload extends Model
{
    protected $fillable = [
        'uuid',
        'original_filename',
        'mime_type',
        'total_size',
        'chunk_size',
        'total_chunks',
        'uploaded_chunks',
        'checksum',
        'status',
        'storage_path',
    ];

    protected $casts = [
        'uploaded_chunks' => 'array',
        'total_size' => 'integer',
        'chunk_size' => 'integer',
        'total_chunks' => 'integer',
    ];

    /**
     * Boot the model
     */
    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($upload) {
            if (empty($upload->uuid)) {
                $upload->uuid = (string) Str::uuid();
            }
        });
    }

    /**
     * Get all images generated from this upload
     */
    public function images(): HasMany
    {
        return $this->hasMany(Image::class);
    }

    /**
     * Check if upload is complete
     */
    public function isComplete(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * Get the percentage of upload completion
     */
    public function getProgressPercentage(): float
    {
        if ($this->total_chunks === 0) {
            return 0;
        }
        
        $uploadedCount = is_array($this->uploaded_chunks) ? count($this->uploaded_chunks) : 0;
        return ($uploadedCount / $this->total_chunks) * 100;
    }

    /**
     * Check if a specific chunk has been uploaded
     */
    public function hasChunk(int $chunkNumber): bool
    {
        return in_array($chunkNumber, $this->uploaded_chunks ?? []);
    }

    /**
     * Mark a chunk as uploaded
     */
    public function addChunk(int $chunkNumber): void
    {
        $chunks = $this->uploaded_chunks ?? [];
        
        if (!in_array($chunkNumber, $chunks)) {
            $chunks[] = $chunkNumber;
            sort($chunks);
            $this->uploaded_chunks = $chunks;
        }
    }
}
