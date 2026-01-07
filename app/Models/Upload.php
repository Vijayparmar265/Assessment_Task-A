<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
        'total_size' => 'integer',
        'chunk_size' => 'integer',
        'total_chunks' => 'integer',
        'uploaded_chunks' => 'array',
    ];

    public function images(): HasMany
    {
        return $this->hasMany(Image::class);
    }

    public function isComplete(): bool
    {
        return $this->status === 'completed';
    }

    public function markAsCompleted(): void
    {
        $this->update(['status' => 'completed']);
    }
}
