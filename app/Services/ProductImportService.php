<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ProductImportService
{
    private array $results = [
        'total' => 0,
        'imported' => 0,
        'updated' => 0,
        'invalid' => 0,
        'duplicates' => 0,
    ];

    private array $seenSkus = [];

    public function import(array $rows): array
    {
        $this->results = [
            'total' => count($rows),
            'imported' => 0,
            'updated' => 0,
            'invalid' => 0,
            'duplicates' => 0,
        ];
        $this->seenSkus = [];

        foreach ($rows as $row) {
            $this->processRow($row);
        }

        return $this->results;
    }

    private function processRow(array $row): void
    {
        // Validate required columns
        if (!$this->hasRequiredColumns($row)) {
            $this->results['invalid']++;
            return;
        }

        $sku = trim($row['sku']);

        // Check for duplicates within the CSV
        if (isset($this->seenSkus[$sku])) {
            $this->results['duplicates']++;
            return;
        }

        $this->seenSkus[$sku] = true;

        // Validate data
        $validator = Validator::make($row, [
            'sku' => 'required|string|max:255',
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'stock_quantity' => 'nullable|integer|min:0',
        ]);

        if ($validator->fails()) {
            $this->results['invalid']++;
            return;
        }

        // Upsert product
        $this->upsertProduct($row);
    }

    private function hasRequiredColumns(array $row): bool
    {
        $required = ['sku', 'name', 'price'];
        foreach ($required as $column) {
            if (!isset($row[$column]) || trim($row[$column]) === '') {
                return false;
            }
        }
        return true;
    }

    private function upsertProduct(array $row): void
    {
        $sku = trim($row['sku']);
        $existing = Product::where('sku', $sku)->first();

        $data = [
            'sku' => $sku,
            'name' => trim($row['name']),
            'description' => $row['description'] ?? null,
            'price' => (float) $row['price'],
            'stock_quantity' => isset($row['stock_quantity']) ? (int) $row['stock_quantity'] : 0,
        ];

        if ($existing) {
            $existing->update($data);
            $this->results['updated']++;
        } else {
            Product::create($data);
            $this->results['imported']++;
        }
    }

    public function validateCsvStructure(string $filePath): array
    {
        try {
            if (!file_exists($filePath)) {
                return [
                    'valid' => false,
                    'errors' => ['File does not exist'],
                ];
            }

            $file = fopen($filePath, 'r');
            $headers = fgetcsv($file);
            
            if (!$headers) {
                fclose($file);
                return [
                    'valid' => false,
                    'errors' => ['CSV file is empty or invalid'],
                ];
            }

            // Check required headers
            $requiredHeaders = ['sku', 'name', 'price'];
            $missingHeaders = array_diff($requiredHeaders, $headers);

            if (!empty($missingHeaders)) {
                fclose($file);
                return [
                    'valid' => false,
                    'errors' => ['Missing required columns: ' . implode(', ', $missingHeaders)],
                ];
            }

            // Count rows
            $rowCount = 0;
            while (fgetcsv($file) !== false) {
                $rowCount++;
            }
            fclose($file);

            return [
                'valid' => true,
                'headers' => $headers,
                'row_count' => $rowCount,
            ];

        } catch (\Exception $e) {
            return [
                'valid' => false,
                'errors' => [$e->getMessage()],
            ];
        }
    }

    public function startImport(string $filePath, string $filename): \App\Models\ImportLog
    {
        $validation = $this->validateCsvStructure($filePath);

        return \App\Models\ImportLog::create([
            'filename' => $filename,
            'total_rows' => $validation['row_count'] ?? 0,
            'imported_count' => 0,
            'updated_count' => 0,
            'invalid_count' => 0,
            'duplicate_count' => 0,
            'status' => 'processing',
            'started_at' => now(),
        ]);
    }

    public function processImport(\App\Models\ImportLog $importLog, string $filePath): void
    {
        try {
            $file = fopen($filePath, 'r');
            $headers = fgetcsv($file);
            
            $rows = [];
            while (($data = fgetcsv($file)) !== false) {
                $rows[] = array_combine($headers, $data);
            }
            fclose($file);

            // Process import
            $results = $this->import($rows);

            // Update import log
            $importLog->update([
                'imported_count' => $results['imported'],
                'updated_count' => $results['updated'],
                'invalid_count' => $results['invalid'],
                'duplicate_count' => $results['duplicates'],
                'status' => 'completed',
                'completed_at' => now(),
            ]);

        } catch (\Exception $e) {
            $importLog->markFailed(['error' => $e->getMessage()]);
            throw $e;
        }
    }
}
