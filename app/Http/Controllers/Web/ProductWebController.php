<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Image;
use App\Models\Upload;
use App\Services\ImageProcessingService;
use App\Services\ChunkedUploadService;
use App\Jobs\ProcessImageVariantsJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ProductWebController extends Controller
{
    public function __construct(
        private ImageProcessingService $imageService,
        private ChunkedUploadService $uploadService
    ) {}

    /**
     * Display products listing
     */
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 20);
        $perPage = in_array($perPage, [10, 20, 50, 100]) ? $perPage : 20;
        
        $products = Product::with(['primaryImage'])
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        return view('products.index', compact('products'));
    }

    /**
     * Show product details
     */
    public function show($id)
    {
        $product = Product::with(['images', 'primaryImage'])->findOrFail($id);
        return view('products.show', compact('product'));
    }

    /**
     * Show product edit form
     */
    public function edit($id)
    {
        $product = Product::with(['images'])->findOrFail($id);
        
        return view('products.edit', compact('product'));
    }

    /**
     * Show image upload page for product
     */
    public function uploadImage($id)
    {
        $product = Product::with(['images'])->findOrFail($id);
        
        return view('products.upload-image', compact('product'));
    }

    /**
     * Set primary image for a product
     */
    public function setPrimaryImage(Request $request, int $id)
    {
        $product = Product::find($id);

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'image_id' => 'required|integer|exists:images,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $image = Image::find($request->image_id);

            $this->imageService->setPrimaryImage($product, $image);

            return response()->json([
                'success' => true,
                'message' => 'Primary image set successfully',
                'data' => [
                    'product_id' => $product->id,
                    'primary_image_id' => $product->fresh()->primary_image_id,
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to set primary image',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Initialize a new chunked upload
     */
    public function initializeUpload(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'filename' => 'required|string|max:255',
            'mime_type' => 'required|string|in:image/jpeg,image/jpg,image/png,image/gif,image/webp,image/bmp',
            'total_size' => 'required|integer|min:1|max:10485760', // 10MB max
            'total_chunks' => 'required|integer|min:1',
            'checksum' => 'nullable|string|size:64',
            'chunk_size' => 'nullable|integer|min:1024',
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $upload = $this->uploadService->initializeUpload(
                filename: $request->filename,
                mimeType: $request->mime_type,
                totalSize: $request->total_size,
                totalChunks: $request->total_chunks,
                checksum: $request->checksum,
                chunkSize: $request->chunk_size ?? 1048576
            );

            return response()->json([
                'success' => true,
                'message' => 'Upload initialized successfully',
                'data' => [
                    'uuid' => $upload->uuid,
                    'total_chunks' => $upload->total_chunks,
                    'chunk_size' => $upload->chunk_size,
                ],
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to initialize upload',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Upload a single chunk
     */
    public function uploadChunk(Request $request, string $uuid)
    {
        $validator = Validator::make($request->all(), [
            'chunk_number' => 'required|integer|min:0',
            'chunk_file' => 'required|file',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $result = $this->uploadService->uploadChunk(
                uploadUuid: $uuid,
                chunkNumber: $request->chunk_number,
                chunkFile: $request->file('chunk_file')
            );

            return response()->json([
                'success' => true,
                'data' => $result,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to upload chunk',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Complete the upload and assemble chunks
     */
    public function completeUpload(Request $request, string $uuid)
    {
        $allowedTypes = [
            'App\Models\Product',
            'App\Models\Category',
            'App\Models\User',
        ];
        
        $validator = Validator::make($request->all(), [
            'imageable_type' => 'nullable|string',
            'imageable_id' => 'nullable|integer',
            'set_as_primary' => 'nullable|boolean',
            'process_sync' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            \Log::info('Starting upload completion', [
                'uuid' => $uuid,
                'imageable_type' => $request->imageable_type,
                'imageable_id' => $request->imageable_id,
            ]);

            $upload = $this->uploadService->completeUpload($uuid);

            \Log::info('Upload completed successfully', [
                'uuid' => $uuid,
                'storage_path' => $upload->storage_path,
            ]);

            if ($request->imageable_type && $request->imageable_id) {
                $processSync = $request->get('process_sync', true);
                
                if ($processSync) {
                    $imageableClass = $request->imageable_type;
                    $imageableClass = str_replace('\\\\', '\\', $imageableClass);
                    
                    if (!in_array($imageableClass, $allowedTypes)) {
                        \Log::error('Imageable type not in whitelist', [
                            'received' => $imageableClass,
                            'allowed' => $allowedTypes,
                        ]);
                        throw new \InvalidArgumentException("Imageable type not allowed: {$imageableClass}");
                    }
                    
                    if (!class_exists($imageableClass)) {
                        throw new \InvalidArgumentException("Invalid imageable_type: {$imageableClass}");
                    }
                    
                    $imageable = $imageableClass::findOrFail($request->imageable_id);
                    
                    \Log::info('Processing image variants', [
                        'uuid' => $uuid,
                        'imageable_type' => $imageableClass,
                        'imageable_id' => $request->imageable_id,
                    ]);

                    $images = $this->imageService->processImage(
                        $upload,
                        $imageable,
                        $request->set_as_primary ?? false
                    );
                    
                    \Log::info('Image processing completed', [
                        'uuid' => $uuid,
                        'images_created' => count($images),
                    ]);

                    $message = 'Upload completed and images processed successfully';
                    
                    return response()->json([
                        'success' => true,
                        'message' => $message,
                        'data' => [
                            'uuid' => $upload->uuid,
                            'storage_path' => $upload->storage_path,
                            'status' => $upload->status,
                            'images_created' => count($images),
                            'primary_image_id' => $imageable->fresh()->primary_image_id,
                        ],
                    ]);
                } else {
                    ProcessImageVariantsJob::dispatch(
                        $upload,
                        $request->imageable_type,
                        $request->imageable_id,
                        $request->set_as_primary ?? false
                    );

                    $message = 'Upload completed and image processing queued';
                }
            } else {
                $message = 'Upload completed successfully';
            }

            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => [
                    'uuid' => $upload->uuid,
                    'storage_path' => $upload->storage_path,
                    'status' => $upload->status,
                ],
            ]);

        } catch (\Exception $e) {
            \Log::error('Upload completion failed', [
                'uuid' => $uuid,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to complete upload',
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ], 500);
        }
    }
}