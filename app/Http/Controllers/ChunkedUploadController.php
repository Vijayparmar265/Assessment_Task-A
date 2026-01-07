<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\ChunkedUploadService;
use App\Services\ImageProcessingService;
use Illuminate\Http\Request;

class ChunkedUploadController extends Controller
{
    public function __construct(
        private ChunkedUploadService $uploadService,
        private ImageProcessingService $imageService
    ) {}

    public function initiate(Request $request)
    {
        $request->validate([
            'filename' => 'required|string',
            'total_size' => 'required|integer|min:1',
            'mime_type' => 'required|string',
        ]);

        $upload = $this->uploadService->initiate(
            $request->filename,
            $request->total_size,
            $request->mime_type
        );

        return response()->json([
            'success' => true,
            'upload' => [
                'id' => $upload->id,
                'identifier' => $upload->identifier,
                'uploaded_size' => $upload->uploaded_size,
            ],
        ]);
    }

    public function uploadChunk(Request $request, string $identifier)
    {
        $request->validate([
            'chunk_index' => 'required|integer|min:0',
            'chunk_data' => 'required|string',
        ]);

        $upload = $this->uploadService->resume($identifier);

        if (!$upload) {
            return response()->json([
                'success' => false,
                'message' => 'Upload not found or already completed',
            ], 404);
        }

        // Decode base64 chunk data
        $chunkData = base64_decode($request->chunk_data);

        $this->uploadService->uploadChunk($upload, $chunkData, $request->chunk_index);

        return response()->json([
            'success' => true,
            'uploaded_size' => $upload->fresh()->uploaded_size,
        ]);
    }

    public function complete(Request $request, string $identifier)
    {
        $request->validate([
            'checksum' => 'required|string',
            'product_id' => 'required|integer|exists:products,id',
            'set_primary' => 'boolean',
        ]);

        $upload = $this->uploadService->resume($identifier);

        if (!$upload) {
            return response()->json([
                'success' => false,
                'message' => 'Upload not found',
            ], 404);
        }

        $success = $this->uploadService->complete($upload, $request->checksum);

        if (!$success) {
            return response()->json([
                'success' => false,
                'message' => 'Checksum validation failed',
            ], 400);
        }

        // Process images
        $product = Product::findOrFail($request->product_id);
        $images = $this->imageService->processUpload(
            $upload->fresh(),
            $product,
            $request->boolean('set_primary', false)
        );

        return response()->json([
            'success' => true,
            'images' => $images,
        ]);
    }

    public function resume(string $identifier)
    {
        $upload = $this->uploadService->resume($identifier);

        if (!$upload) {
            return response()->json([
                'success' => false,
                'message' => 'Upload not found or already completed',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'upload' => [
                'id' => $upload->id,
                'identifier' => $upload->identifier,
                'uploaded_size' => $upload->uploaded_size,
                'total_size' => $upload->total_size,
            ],
        ]);
    }
}
