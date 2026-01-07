<?php

namespace App\Services;

use App\Models\Upload;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Http\UploadedFile;

class ChunkedUploadService
{
    private const CHUNK_SIZE = 1024 * 1024; // 1MB chunks

    /**
     * Initialize a new chunked upload
     */
    public function initializeUpload(
        string $filename,
        string $mimeType,
        int $totalSize,
        int $totalChunks,
        ?string $checksum = null,
        int $chunkSize = self::CHUNK_SIZE
    ): Upload {
        $uuid = Str::uuid()->toString();

        return Upload::create([
            'uuid' => $uuid,
            'original_filename' => $filename,
            'mime_type' => $mimeType,
            'total_size' => $totalSize,
            'chunk_size' => $chunkSize,
            'total_chunks' => $totalChunks,
            'uploaded_chunks' => [],
            'checksum' => $checksum,
            'status' => 'pending',
        ]);
    }

    /**
     * Upload a single chunk
     */
    public function uploadChunk(string $uploadUuid, int $chunkNumber, UploadedFile $chunkFile): array
    {
        $upload = Upload::where('uuid', $uploadUuid)->firstOrFail();

        if ($upload->status === 'completed') {
            throw new \Exception('Upload already completed');
        }

        // Ensure directory exists
        $chunkDir = "uploads/{$upload->uuid}/chunks";
        if (!Storage::disk('local')->exists($chunkDir)) {
            Storage::disk('local')->makeDirectory($chunkDir);
        }

        // Store the chunk
        $chunkPath = $this->getChunkPath($upload->uuid, $chunkNumber);
        $chunkFile->storeAs(dirname($chunkPath), basename($chunkPath), 'local');

        // Update uploaded chunks tracking
        $uploadedChunks = $upload->uploaded_chunks ?? [];
        if (!in_array($chunkNumber, $uploadedChunks)) {
            $uploadedChunks[] = $chunkNumber;
            $upload->update([
                'uploaded_chunks' => $uploadedChunks,
                'status' => 'uploading',
            ]);
        }

        return [
            'chunk_number' => $chunkNumber,
            'uploaded_chunks' => count($uploadedChunks),
            'total_chunks' => $upload->total_chunks,
            'is_complete' => count($uploadedChunks) === $upload->total_chunks,
        ];
    }

    /**
     * Complete the upload and assemble chunks
     */
    public function completeUpload(string $uploadUuid): Upload
    {
        $upload = Upload::where('uuid', $uploadUuid)->firstOrFail();

        if ($upload->status === 'completed') {
            return $upload;
        }

        // Verify all chunks are uploaded
        $uploadedChunks = $upload->uploaded_chunks ?? [];
        if (count($uploadedChunks) !== $upload->total_chunks) {
            throw new \Exception('Not all chunks have been uploaded');
        }

        // Assemble all chunks into final file
        $finalPath = $this->assembleFinalFile($upload);

        // Verify checksum if provided
        if ($upload->checksum) {
            $actualChecksum = hash_file('sha256', Storage::disk('local')->path($finalPath));
            if ($actualChecksum !== $upload->checksum) {
                $this->cleanup($upload);
                throw new \Exception('Checksum verification failed');
            }
        }

        $upload->update([
            'storage_path' => $finalPath,
            'status' => 'completed',
        ]);

        // Clean up chunk files
        $this->cleanupChunks($upload);

        return $upload;
    }

    /**
     * Resume an existing upload
     */
    public function resume(string $uuid): ?Upload
    {
        return Upload::where('uuid', $uuid)
            ->whereIn('status', ['pending', 'uploading'])
            ->first();
    }

    /**
     * Assemble all chunks into final file
     */
    private function assembleFinalFile(Upload $upload): string
    {
        $finalDir = "uploads/{$upload->uuid}";
        $finalPath = "{$finalDir}/{$upload->original_filename}";
        
        // Ensure directory exists
        if (!Storage::disk('local')->exists($finalDir)) {
            Storage::disk('local')->makeDirectory($finalDir);
        }

        // Sort chunks to ensure correct order
        $uploadedChunks = $upload->uploaded_chunks ?? [];
        sort($uploadedChunks);

        // Use temporary file for better memory efficiency with large files
        $tempPath = Storage::disk('local')->path($finalPath);
        $handle = fopen($tempPath, 'wb');

        if (!$handle) {
            throw new \Exception("Failed to create final file");
        }

        try {
            foreach ($uploadedChunks as $chunkNumber) {
                $chunkPath = $this->getChunkPath($upload->uuid, $chunkNumber);
                
                if (!Storage::disk('local')->exists($chunkPath)) {
                    throw new \Exception("Chunk {$chunkNumber} not found at {$chunkPath}");
                }

                $chunkContent = Storage::disk('local')->get($chunkPath);
                fwrite($handle, $chunkContent);
            }
        } finally {
            fclose($handle);
        }

        return $finalPath;
    }

    /**
     * Get chunk storage path
     */
    private function getChunkPath(string $uuid, int $chunkNumber): string
    {
        return "uploads/{$uuid}/chunks/chunk_{$chunkNumber}";
    }

    /**
     * Clean up chunk files after assembly
     */
    private function cleanupChunks(Upload $upload): void
    {
        $chunkDir = "uploads/{$upload->uuid}/chunks";
        Storage::disk('local')->deleteDirectory($chunkDir);
    }

    /**
     * Clean up all upload files
     */
    private function cleanup(Upload $upload): void
    {
        Storage::disk('local')->deleteDirectory("uploads/{$upload->uuid}");
        $upload->update(['status' => 'failed']);
    }

    /**
     * Get the path to the uploaded file
     */
    public function getUploadedPath(Upload $upload): string
    {
        return $upload->storage_path ?? "uploads/{$upload->uuid}/{$upload->original_filename}";
    }
}
