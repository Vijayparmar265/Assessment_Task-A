<?php

namespace App\Services;

use App\Models\Upload;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ChunkedUploadService
{
    private const CHUNK_STORAGE_PATH = 'chunks';
    private const FINAL_STORAGE_PATH = 'uploads';
    private const STORAGE_DISK = 'public'; // Use public disk for web-accessible files

    /**
     * Initialize a new chunked upload
     */
    public function initializeUpload(
        string $filename,
        string $mimeType,
        int $totalSize,
        int $totalChunks,
        ?string $checksum = null,
        int $chunkSize = 1048576 // 1MB default
    ): Upload {
        $upload = Upload::create([
            'uuid' => (string) Str::uuid(),
            'original_filename' => $filename,
            'mime_type' => $mimeType,
            'total_size' => $totalSize,
            'chunk_size' => $chunkSize,
            'total_chunks' => $totalChunks,
            'uploaded_chunks' => [],
            'checksum' => $checksum,
            'status' => 'pending',
        ]);

        // Create temporary directory for chunks (use local disk for temp files)
        $this->ensureChunkDirectory($upload->uuid);

        Log::info("Chunked upload initialized", [
            'uuid' => $upload->uuid,
            'filename' => $filename,
            'total_chunks' => $totalChunks,
        ]);

        return $upload;
    }

    /**
     * Upload a single chunk
     */
    public function uploadChunk(
        string $uploadUuid,
        int $chunkNumber,
        UploadedFile $chunkFile
    ): array {
        $upload = Upload::where('uuid', $uploadUuid)->firstOrFail();

        // Validate chunk number
        if ($chunkNumber < 0 || $chunkNumber >= $upload->total_chunks) {
            throw new \InvalidArgumentException("Invalid chunk number: {$chunkNumber}");
        }

        // Check if chunk already exists (idempotent)
        if ($upload->hasChunk($chunkNumber)) {
            Log::info("Chunk already uploaded, skipping", [
                'uuid' => $uploadUuid,
                'chunk' => $chunkNumber,
            ]);

            return [
                'success' => true,
                'message' => 'Chunk already exists',
                'chunk_number' => $chunkNumber,
                'progress' => $upload->getProgressPercentage(),
            ];
        }

        // Store chunk in local disk (temporary)
        $chunkPath = $this->getChunkPath($upload->uuid, $chunkNumber);
        Storage::disk('local')->put($chunkPath, $chunkFile->get());

        // Update upload record
        $upload->addChunk($chunkNumber);
        $upload->status = 'uploading';
        $upload->save();

        Log::info("Chunk uploaded successfully", [
            'uuid' => $uploadUuid,
            'chunk' => $chunkNumber,
            'progress' => $upload->getProgressPercentage(),
        ]);

        return [
            'success' => true,
            'message' => 'Chunk uploaded successfully',
            'chunk_number' => $chunkNumber,
            'progress' => $upload->getProgressPercentage(),
            'uploaded_chunks' => count($upload->uploaded_chunks ?? []),
            'total_chunks' => $upload->total_chunks,
        ];
    }

    /**
     * Complete the upload by assembling all chunks
     */
    public function completeUpload(string $uploadUuid): Upload
    {
        $upload = Upload::where('uuid', $uploadUuid)->firstOrFail();

        // Verify all chunks are uploaded
        if (count($upload->uploaded_chunks ?? []) !== $upload->total_chunks) {
            throw new \RuntimeException(
                "Not all chunks uploaded. Expected {$upload->total_chunks}, got " . 
                count($upload->uploaded_chunks ?? [])
            );
        }

        // Assemble chunks
        $finalPath = $this->assembleChunks($upload);

        // Validate checksum if provided
        if ($upload->checksum) {
            $this->validateChecksum($finalPath, $upload->checksum);
        }

        // Update upload record
        $upload->storage_path = $finalPath;
        $upload->status = 'completed';
        $upload->save();

        // Cleanup chunks
        $this->cleanupChunks($upload->uuid);

        Log::info("Upload completed successfully", [
            'uuid' => $uploadUuid,
            'path' => $finalPath,
        ]);

        return $upload;
    }

    /**
     * Resume an interrupted upload
     */
    public function getUploadStatus(string $uploadUuid): array
    {
        $upload = Upload::where('uuid', $uploadUuid)->firstOrFail();

        $missingChunks = [];
        for ($i = 0; $i < $upload->total_chunks; $i++) {
            if (!$upload->hasChunk($i)) {
                $missingChunks[] = $i;
            }
        }

        return [
            'uuid' => $upload->uuid,
            'status' => $upload->status,
            'progress' => $upload->getProgressPercentage(),
            'uploaded_chunks' => $upload->uploaded_chunks ?? [],
            'missing_chunks' => $missingChunks,
            'total_chunks' => $upload->total_chunks,
            'is_complete' => $upload->isComplete(),
        ];
    }

    /**
     * Assemble all chunks into final file
     */
    private function assembleChunks(Upload $upload): string
    {
        $finalFilename = $this->generateFinalFilename($upload);
        $finalPath = self::FINAL_STORAGE_PATH . '/' . $finalFilename;
        
        // Use public disk for final file (web-accessible)
        $finalFile = Storage::disk(self::STORAGE_DISK)->path($finalPath);
        
        // Ensure directory exists
        $directory = dirname($finalFile);
        if (!file_exists($directory)) {
            mkdir($directory, 0755, true);
        }

        $handle = fopen($finalFile, 'wb');
        if (!$handle) {
            throw new \RuntimeException("Failed to create final file: {$finalPath}");
        }

        try {
            // Append each chunk in order (chunks are in local disk)
            for ($i = 0; $i < $upload->total_chunks; $i++) {
                $chunkPath = Storage::disk('local')->path($this->getChunkPath($upload->uuid, $i));
                
                if (!file_exists($chunkPath)) {
                    throw new \RuntimeException("Chunk {$i} not found at {$chunkPath}");
                }

                $chunkData = file_get_contents($chunkPath);
                fwrite($handle, $chunkData);
            }
        } finally {
            fclose($handle);
        }

        return $finalPath;
    }

    /**
     * Validate file checksum
     */
    private function validateChecksum(string $filePath, string $expectedChecksum): void
    {
        $actualChecksum = hash_file('sha256', Storage::disk(self::STORAGE_DISK)->path($filePath));

        if ($actualChecksum !== $expectedChecksum) {
            // Delete corrupted file
            Storage::disk(self::STORAGE_DISK)->delete($filePath);

            throw new \RuntimeException(
                "Checksum mismatch! Expected: {$expectedChecksum}, Got: {$actualChecksum}"
            );
        }

        Log::info("Checksum validation passed", [
            'path' => $filePath,
            'checksum' => $actualChecksum,
        ]);
    }

    /**
     * Get chunk storage path
     */
    private function getChunkPath(string $uuid, int $chunkNumber): string
    {
        return self::CHUNK_STORAGE_PATH . '/' . $uuid . '/chunk_' . str_pad($chunkNumber, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Ensure chunk directory exists
     */
    private function ensureChunkDirectory(string $uuid): void
    {
        $path = self::CHUNK_STORAGE_PATH . '/' . $uuid;
        Storage::disk('local')->makeDirectory($path); // Chunks in local disk
    }

    /**
     * Cleanup chunk files after assembly
     */
    private function cleanupChunks(string $uuid): void
    {
        $path = self::CHUNK_STORAGE_PATH . '/' . $uuid;
        Storage::disk('local')->deleteDirectory($path); // Clean from local disk

        Log::info("Cleaned up chunks", ['uuid' => $uuid]);
    }

    /**
     * Generate final filename
     */
    private function generateFinalFilename(Upload $upload): string
    {
        $extension = pathinfo($upload->original_filename, PATHINFO_EXTENSION);
        return $upload->uuid . '.' . $extension;
    }

    /**
     * Cancel and cleanup an upload
     */
    public function cancelUpload(string $uploadUuid): void
    {
        $upload = Upload::where('uuid', $uploadUuid)->firstOrFail();

        // Cleanup chunks
        $this->cleanupChunks($upload->uuid);

        // Update status
        $upload->status = 'failed';
        $upload->save();

        Log::info("Upload cancelled", ['uuid' => $uploadUuid]);
    }
}
