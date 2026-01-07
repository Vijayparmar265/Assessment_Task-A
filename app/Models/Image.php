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
        'variant',
        'variant_type',
        'path',
        'width',
        'height',
        'size',
        'file_size',
    ];

    protected $casts = [
        'width' => 'integer',
        'height' => 'integer',
        'file_size' => 'integer',
    ];

    public function upload(): BelongsTo
    {
        return $this->belongsTo(Upload::class);
    }

    public function imageable(): MorphTo
    {
        return $this->morphTo();
    }
}
