<?php

namespace App\Jobs;

use App\Models\ImportLog;
use App\Services\ProductImportService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessProductImportJob implements ShouldQueue
{
    use Queueable, InteractsWithQueue, SerializesModels;

    public $timeout = 3600; // 1 hour timeout for large imports
    public $tries = 3;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public ImportLog $importLog,
        public string $filePath
    ) {}

    /**
     * Execute the job.
     */
    public function handle(ProductImportService $importService): void
    {
        Log::info("Processing product import job", [
            'import_log_id' => $this->importLog->id,
            'file_path' => $this->filePath,
        ]);

        try {
            $importService->processImport($this->importLog, $this->filePath);
            
            Log::info("Product import job completed", [
                'import_log_id' => $this->importLog->id,
                'summary' => $this->importLog->getSummary(),
            ]);

        } catch (\Exception $e) {
            Log::error("Product import job failed", [
                'import_log_id' => $this->importLog->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            $this->importLog->markFailed([
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error("Product import job failed permanently", [
            'import_log_id' => $this->importLog->id,
            'error' => $exception->getMessage(),
        ]);

        $this->importLog->markFailed([
            'error' => $exception->getMessage(),
            'permanently_failed' => true,
        ]);
    }
}
