<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\Product;
use App\Models\ImportLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

/**
 * Task B: Advanced Product Upsert Operations
 * Tests for concurrent operations, CSV imports, and bulk upserts
 */
class ProductUpsertTaskBTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test concurrent upsert operations don't create duplicates
     */
    public function test_concurrent_upsert_does_not_create_duplicates(): void
    {
        $sku = 'TEST-CONCURRENT-001';

        DB::transaction(function () use ($sku) {
            Product::lockForUpdate()->firstOrCreate(
                ['sku' => $sku],
                [
                    'name' => 'First Attempt',
                    'price' => 10.00,
                    'stock_quantity' => 1,
                ]
            );
        });

        DB::transaction(function () use ($sku) {
            $product = Product::lockForUpdate()->firstOrCreate(
                ['sku' => $sku],
                [
                    'name' => 'Second Attempt',
                    'price' => 20.00,
                    'stock_quantity' => 2,
                ]
            );

            if (!$product->wasRecentlyCreated) {
                $product->update([
                    'name' => 'Second Attempt',
                    'price' => 20.00,
                    'stock_quantity' => 2,
                ]);
            }
        });

        $this->assertEquals(1, Product::where('sku', $sku)->count());
    }

    /**
     * Test CSV import upsert behavior
     */
    public function test_csv_import_upserts_correctly(): void
    {
        $importLog = ImportLog::create([
            'filename' => 'test_import.csv',
            'status' => 'processing',
            'started_at' => now(),
        ]);

        $existingProduct = Product::create([
            'sku' => 'IMPORT-001',
            'name' => 'Original Product',
            'price' => 100.00,
            'stock_quantity' => 10,
        ]);

        $row = [
            'sku' => 'IMPORT-001',
            'name' => 'Updated Product',
            'description' => 'Updated via import',
            'price' => '150.00',
            'stock_quantity' => '20',
        ];

        $product = Product::lockForUpdate()->firstOrCreate(
            ['sku' => $row['sku']],
            [
                'name' => $row['name'],
                'description' => $row['description'] ?? null,
                'price' => (float) $row['price'],
                'stock_quantity' => (int) $row['stock_quantity'],
            ]
        );

        if (!$product->wasRecentlyCreated) {
            $product->update([
                'name' => $row['name'],
                'description' => $row['description'] ?? null,
                'price' => (float) $row['price'],
                'stock_quantity' => (int) $row['stock_quantity'],
            ]);
            $importLog->incrementUpdated();
        } else {
            $importLog->incrementImported();
        }

        $this->assertEquals(1, Product::where('sku', 'IMPORT-001')->count());
        $this->assertEquals($existingProduct->id, $product->id);
        $this->assertEquals('Updated Product', $product->name);
        $this->assertEquals(150.00, $product->price);
        $this->assertEquals(1, $importLog->fresh()->updated_count);
    }

    /**
     * Test bulk upsert maintains data integrity
     */
    public function test_bulk_upsert_maintains_data_integrity(): void
    {
        $products = [
            ['sku' => 'BULK-001', 'name' => 'Product 1', 'price' => 10.00, 'stock_quantity' => 1],
            ['sku' => 'BULK-002', 'name' => 'Product 2', 'price' => 20.00, 'stock_quantity' => 2],
            ['sku' => 'BULK-003', 'name' => 'Product 3', 'price' => 30.00, 'stock_quantity' => 3],
        ];

        foreach ($products as $productData) {
            Product::create($productData);
        }

        $updates = [
            ['sku' => 'BULK-001', 'name' => 'Updated 1', 'price' => 15.00, 'stock_quantity' => 10],
            ['sku' => 'BULK-002', 'name' => 'Updated 2', 'price' => 25.00, 'stock_quantity' => 20],
            ['sku' => 'BULK-004', 'name' => 'New Product', 'price' => 40.00, 'stock_quantity' => 4],
        ];

        foreach ($updates as $updateData) {
            Product::updateOrCreate(
                ['sku' => $updateData['sku']],
                $updateData
            );
        }

        $this->assertEquals(4, Product::count());
        
        $this->assertDatabaseHas('products', ['sku' => 'BULK-001', 'name' => 'Updated 1']);
        $this->assertDatabaseHas('products', ['sku' => 'BULK-002', 'name' => 'Updated 2']);
        $this->assertDatabaseHas('products', ['sku' => 'BULK-003', 'name' => 'Product 3']);
        $this->assertDatabaseHas('products', ['sku' => 'BULK-004', 'name' => 'New Product']);
    }
}
