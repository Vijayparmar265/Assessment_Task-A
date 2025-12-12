<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImportLog extends Model
{
    protected $fillable = [
        'filename',
        'total_rows',
        'imported_count',
        'updated_count',
        'invalid_count',
        'duplicate_count',
        'status',
        'error_details',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'total_rows' => 'integer',
        'imported_count' => 'integer',
        'updated_count' => 'integer',
        'invalid_count' => 'integer',
        'duplicate_count' => 'integer',
        'error_details' => 'array',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    /**
     * Check if import is still processing
     */
    public function isProcessing(): bool
    {
        return $this->status === 'processing';
    }

    /**
     * Check if import completed successfully
     */
    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * Check if import failed
     */
    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }

    /**
     * Get the progress percentage
     */
    public function getProgressPercentage(): float
    {
        if ($this->total_rows === 0) {
            return 0;
        }
        
        $processed = $this->imported_count + $this->updated_count + $this->invalid_count;
        return ($processed / $this->total_rows) * 100;
    }

    /**
     * Get summary as array
     */
    public function getSummary(): array
    {
        return [
            'total' => $this->total_rows,
            'imported' => $this->imported_count,
            'updated' => $this->updated_count,
            'invalid' => $this->invalid_count,
            'duplicates' => $this->duplicate_count,
            'status' => $this->status,
            'progress' => $this->getProgressPercentage(),
        ];
    }

    /**
     * Mark import as completed
     */
    public function markCompleted(): void
    {
        $this->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);
    }

    /**
     * Mark import as failed
     */
    public function markFailed(array $errors = []): void
    {
        $this->update([
            'status' => 'failed',
            'error_details' => $errors,
            'completed_at' => now(),
        ]);
    }

    /**
     * Increment imported count
     */
    public function incrementImported(): void
    {
        $this->increment('imported_count');
    }

    /**
     * Increment updated count
     */
    public function incrementUpdated(): void
    {
        $this->increment('updated_count');
    }

    /**
     * Increment invalid count
     */
    public function incrementInvalid(): void
    {
        $this->increment('invalid_count');
    }

    /**
     * Increment duplicate count
     */
    public function incrementDuplicate(): void
    {
        $this->increment('duplicate_count');
    }
}
