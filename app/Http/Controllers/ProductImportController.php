<?php

namespace App\Http\Controllers;

use App\Services\ImageProcessingService;
use App\Services\ProductImportService;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\ProductsImport;
use App\Models\Product;

class ProductImportController extends Controller
{
    public function __construct(
        private ProductImportService $importService,
        private ImageProcessingService $imageService
    ) {}

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt',
        ]);

        $file = $request->file('file');
        $rows = array_map('str_getcsv', file($file->getRealPath()));
        
        // Extract headers
        $headers = array_shift($rows);
        
        // Convert to associative arrays
        $data = array_map(function ($row) use ($headers) {
            return array_combine($headers, $row);
        }, $rows);

        // Process import
        $results = $this->importService->import($data);

        // Process images if image_url column exists
        if (isset($headers[array_search('image_url', $headers)])) {
            $this->processImages($data);
        }

        return response()->json([
            'success' => true,
            'results' => $results,
        ]);
    }

    private function processImages(array $rows): void
    {
        foreach ($rows as $row) {
            if (empty($row['image_url']) || empty($row['sku'])) {
                continue;
            }

            $product = Product::where('sku', $row['sku'])->first();
            if ($product) {
                $this->imageService->attachImageFromCsv($row['image_url'], $product);
            }
        }
    }
}
