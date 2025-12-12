<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ImportLog;
use App\Models\Upload;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class ProductImportService
{
    private const REQUIRED_COLUMNS = ['sku', 'name', 'price', 'stock_quantity'];
    private const BATCH_SIZE = 100; // Optimized for speed

    private ImageProcessingService $imageProcessingService;

    public function __construct(ImageProcessingService $imageProcessingService)
    {
        $this->imageProcessingService = $imageProcessingService;
    }

    /**
     * Start CSV import process
     */
    public function startImport(string $filePath, string $filename): ImportLog
    {
        $importLog = ImportLog::create([
            'filename' => $filename,
            'status' => 'processing',
            'started_at' => now(),
        ]);

        Log::info("Import started", [
            'import_log_id' => $importLog->id,
            'filename' => $filename,
        ]);

        return $importLog;
    }

    /**
     * Process CSV file and import products
     */
    public function processImport(ImportLog $importLog, string $filePath): ImportLog
    {
        try {
            // Read CSV file
            $rows = $this->readCsvFile($filePath);
            
            $importLog->total_rows = count($rows);
            $importLog->save();

            // Process in batches for better performance
            $batches = array_chunk($rows, self::BATCH_SIZE);

            foreach ($batches as $batch) {
                $this->processBatch($batch, $importLog);
            }

            $importLog->markCompleted();

            Log::info("Import completed successfully", [
                'import_log_id' => $importLog->id,
                'summary' => $importLog->getSummary(),
            ]);

        } catch (\Exception $e) {
            $importLog->markFailed(['error' => $e->getMessage()]);
            
            Log::error("Import failed", [
                'import_log_id' => $importLog->id,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }

        return $importLog;
    }

    /**
     * Read and parse CSV file
     */
    private function readCsvFile(string $filePath): array
    {
        $rows = [];
        
        if (($handle = fopen($filePath, 'r')) !== false) {
            // Read header row
            $headers = fgetcsv($handle);
            
            if (!$headers) {
                throw new \RuntimeException("CSV file is empty or invalid");
            }

            // Normalize headers (lowercase, trim)
            $headers = array_map(fn($h) => strtolower(trim($h)), $headers);

            // Read data rows
            while (($data = fgetcsv($handle)) !== false) {
                if (count($data) === count($headers)) {
                    $rows[] = array_combine($headers, $data);
                }
            }
            
            fclose($handle);
        } else {
            throw new \RuntimeException("Failed to open CSV file: {$filePath}");
        }

        return $rows;
    }

    /**
     * Process a batch of rows - OPTIMIZED FOR SPEED
     */
    private function processBatch(array $rows, ImportLog $importLog): void
    {
        $batchStats = [
            'imported' => 0,
            'updated' => 0,
            'invalid' => 0,
            'duplicate' => 0,
        ];

        // Bulk load existing SKUs for faster lookup
        $skus = array_column($rows, 'sku');
        $existingProducts = Product::whereIn('sku', $skus)->pluck('id', 'sku')->toArray();

        foreach ($rows as $row) {
            $result = $this->processRowFast($row, $existingProducts);
            $batchStats[$result]++;
        }

        // Single batch update for all counters
        $importLog->imported_count += $batchStats['imported'];
        $importLog->updated_count += $batchStats['updated'];
        $importLog->invalid_count += $batchStats['invalid'];
        $importLog->duplicate_count += $batchStats['duplicate'];
        $importLog->save();
    }

    /**
     * Fast row processing without individual transactions
     */
    private function processRowFast(array $row, array &$existingProducts): string
    {
        // Validate row
        $validation = $this->validateRow($row);
        if (!$validation['valid']) {
            return 'invalid';
        }

        try {
            $productData = $this->prepareProductData($row);
            $sku = $row['sku'];
            
            if (isset($existingProducts[$sku])) {
                // Update existing
                Product::where('sku', $sku)->update($productData);
                return 'updated';
            } else {
                // Create new
                $product = Product::create($productData);
                $existingProducts[$sku] = $product->id;
                return 'imported';
            }
        } catch (\Exception $e) {
            Log::error("Failed to process row", ['row' => $row, 'error' => $e->getMessage()]);
            return 'invalid';
        }
    }

    /**
     * Process a single row
     * Returns the result type: 'imported', 'updated', 'invalid', or 'duplicate'
     */
    private function processRow(array $row, ImportLog $importLog): string
    {
        // Validate row
        $validation = $this->validateRow($row);

        if (!$validation['valid']) {
            Log::debug("Invalid row", [
                'row' => $row,
                'errors' => $validation['errors'],
            ]);
            
            return 'invalid';
        }

        // Check for duplicate SKU in this import (track duplicates)
        $existingProduct = Product::where('sku', $row['sku'])->first();
        
        try {
            $result = 'invalid';
            
            // Use database transaction for concurrency safety
            DB::transaction(function () use ($row, $existingProduct, &$result) {
                $productData = $this->prepareProductData($row);

                if ($existingProduct) {
                    // Update existing product
                    $existingProduct->update($productData);
                    $result = 'updated';
                    
                    $product = $existingProduct;

                    Log::debug("Product updated", [
                        'sku' => $row['sku'],
                        'id' => $product->id,
                    ]);
                } else {
                    // Create new product with lock to prevent duplicates
                    $product = Product::lockForUpdate()->firstOrCreate(
                        ['sku' => $row['sku']],
                        $productData
                    );

                    if ($product->wasRecentlyCreated) {
                        $result = 'imported';
                        
                        Log::debug("Product created", [
                            'sku' => $row['sku'],
                            'id' => $product->id,
                        ]);
                    } else {
                        // Another process created it (concurrent)
                        $product->update($productData);
                        $result = 'duplicate';
                        
                        Log::debug("Concurrent duplicate handled", [
                            'sku' => $row['sku'],
                        ]);
                    }
                }

                // Process image if provided
                if (!empty($row['image_uuid'])) {
                    $this->linkImageToProduct($product, $row['image_uuid']);
                }
            });

            return $result;

        } catch (\Exception $e) {
            Log::error("Failed to process row", [
                'row' => $row,
                'error' => $e->getMessage(),
            ]);
            
            return 'invalid';
        }
    }

    /**
     * Validate a single row
     */
    private function validateRow(array $row): array
    {
        $errors = [];

        // Check required columns
        foreach (self::REQUIRED_COLUMNS as $column) {
            if (!isset($row[$column]) || trim($row[$column]) === '') {
                $errors[] = "Missing required column: {$column}";
            }
        }

        // If missing required columns, return early
        if (!empty($errors)) {
            return ['valid' => false, 'errors' => $errors];
        }

        // Validate data types and formats
        $validator = Validator::make($row, [
            'sku' => 'required|string|max:255',
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'stock_quantity' => 'required|integer|min:0',
            'description' => 'nullable|string',
            'image_uuid' => 'nullable|string|size:36',
        ]);

        if ($validator->fails()) {
            return [
                'valid' => false,
                'errors' => $validator->errors()->all(),
            ];
        }

        return ['valid' => true, 'errors' => []];
    }

    /**
     * Prepare product data for insert/update
     */
    private function prepareProductData(array $row): array
    {
        return [
            'sku' => trim($row['sku']),
            'name' => trim($row['name']),
            'description' => isset($row['description']) ? trim($row['description']) : null,
            'price' => (float) $row['price'],
            'stock_quantity' => (int) $row['stock_quantity'],
        ];
    }

    /**
     * Link image to product
     */
    private function linkImageToProduct(Product $product, string $imageUuid): void
    {
        try {
            $upload = Upload::where('uuid', $imageUuid)
                ->where('status', 'completed')
                ->first();

            if (!$upload) {
                Log::warning("Upload not found or not completed", [
                    'image_uuid' => $imageUuid,
                    'product_id' => $product->id,
                ]);
                return;
            }

            // Check if image already exists for this product (idempotent)
            $existingImage = $product->images()
                ->where('upload_id', $upload->id)
                ->where('variant_type', 'original')
                ->first();

            if ($existingImage) {
                // Already linked, just set as primary if not already
                if ($product->primary_image_id !== $existingImage->id) {
                    $this->imageProcessingService->setPrimaryImage($product, $existingImage);
                }
                
                Log::debug("Image already linked to product", [
                    'product_id' => $product->id,
                    'upload_id' => $upload->id,
                ]);
                
                return;
            }

            // Process and link image
            $images = $this->imageProcessingService->processImage($upload, $product, true);

            Log::info("Image linked to product", [
                'product_id' => $product->id,
                'upload_id' => $upload->id,
                'variants' => count($images),
            ]);

        } catch (\Exception $e) {
            Log::error("Failed to link image to product", [
                'product_id' => $product->id,
                'image_uuid' => $imageUuid,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Get import summary
     */
    public function getImportSummary(ImportLog $importLog): array
    {
        return $importLog->getSummary();
    }

    /**
     * Validate CSV structure before import
     */
    public function validateCsvStructure(string $filePath): array
    {
        try {
            $rows = $this->readCsvFile($filePath);
            
            if (empty($rows)) {
                return [
                    'valid' => false,
                    'errors' => ['CSV file is empty'],
                ];
            }

            // Check if required columns exist
            $headers = array_keys($rows[0]);
            $missingColumns = array_diff(self::REQUIRED_COLUMNS, $headers);

            if (!empty($missingColumns)) {
                return [
                    'valid' => false,
                    'errors' => ['Missing required columns: ' . implode(', ', $missingColumns)],
                ];
            }

            return [
                'valid' => true,
                'row_count' => count($rows),
                'headers' => $headers,
            ];

        } catch (\Exception $e) {
            return [
                'valid' => false,
                'errors' => [$e->getMessage()],
            ];
        }
    }
}
