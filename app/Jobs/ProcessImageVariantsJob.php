<?php

namespace App\Jobs;

use App\Models\Upload;
use App\Services\ImageProcessingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessImageVariantsJob implements ShouldQueue
{
    use Queueable, InteractsWithQueue, SerializesModels;

    public $timeout = 600; // 10 minutes timeout
    public $tries = 3;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public Upload $upload,
        public string $imageableType,
        public int $imageableId,
        public bool $setAsPrimary = false
    ) {}

    /**
     * Execute the job.
     */
    public function handle(ImageProcessingService $imageService): void
    {
        Log::info("Processing image variants job", [
            'upload_id' => $this->upload->id,
            'imageable_type' => $this->imageableType,
            'imageable_id' => $this->imageableId,
        ]);

        try {
            // Get the imageable model
            $imageable = $this->imageableType::findOrFail($this->imageableId);

            // Process image and generate variants
            $images = $imageService->processImage(
                $this->upload,
                $imageable,
                $this->setAsPrimary
            );

            Log::info("Image variants job completed", [
                'upload_id' => $this->upload->id,
                'variants_generated' => count($images),
            ]);

        } catch (\Exception $e) {
            Log::error("Image variants job failed", [
                'upload_id' => $this->upload->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error("Image variants job failed permanently", [
            'upload_id' => $this->upload->id,
            'error' => $exception->getMessage(),
        ]);

        // Update upload status to failed
        $this->upload->update(['status' => 'failed']);
    }
}
