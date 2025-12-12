<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\Product;
use App\Services\ProductImportService;
use App\Models\ImportLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

class ProductUpsertTest extends TestCase
{
    use RefreshDatabase;

    private ProductImportService $importService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->importService = app(ProductImportService::class);
    }

    /**
     * Test creating a new product via upsert
     */
    public function test_creates_new_product_when_sku_does_not_exist(): void
    {
        $productData = [
            'sku' => 'TEST-001',
            'name' => 'Test Product',
            'description' => 'Test Description',
            'price' => 99.99,
            'stock_quantity' => 10,
        ];

        // Verify product doesn't exist
        $this->assertDatabaseMissing('products', ['sku' => 'TEST-001']);

        // Create product
        $product = Product::create($productData);

        // Verify product was created
        $this->assertDatabaseHas('products', [
            'sku' => 'TEST-001',
            'name' => 'Test Product',
            'price' => 99.99,
        ]);

        $this->assertEquals('TEST-001', $product->sku);
        $this->assertEquals('Test Product', $product->name);
    }

    /**
     * Test updating an existing product via upsert
     */
    public function test_updates_existing_product_when_sku_exists(): void
    {
        // Create initial product
        $product = Product::create([
            'sku' => 'TEST-002',
            'name' => 'Original Name',
            'description' => 'Original Description',
            'price' => 50.00,
            'stock_quantity' => 5,
        ]);

        $originalId = $product->id;

        // Update using firstOrCreate pattern (upsert logic)
        $updatedProduct = Product::where('sku', 'TEST-002')->first();
        $updatedProduct->update([
            'name' => 'Updated Name',
            'price' => 75.00,
            'stock_quantity' => 15,
        ]);

        // Verify only one product with this SKU exists
        $this->assertEquals(1, Product::where('sku', 'TEST-002')->count());

        // Verify product was updated, not duplicated
        $this->assertEquals($originalId, $updatedProduct->id);

        // Verify updated values
        $this->assertDatabaseHas('products', [
            'id' => $originalId,
            'sku' => 'TEST-002',
            'name' => 'Updated Name',
            'price' => 75.00,
            'stock_quantity' => 15,
        ]);
    }

    /**
     * Test upsert prevents duplicate SKUs
     */
    public function test_upsert_prevents_duplicate_skus(): void
    {
        // Create first product
        Product::create([
            'sku' => 'TEST-003',
            'name' => 'Product 1',
            'price' => 10.00,
            'stock_quantity' => 1,
        ]);

        // Try to create product with same SKU using updateOrCreate
        $product = Product::updateOrCreate(
            ['sku' => 'TEST-003'],
            [
                'name' => 'Product 2',
                'price' => 20.00,
                'stock_quantity' => 2,
            ]
        );

        // Verify only one product exists
        $this->assertEquals(1, Product::where('sku', 'TEST-003')->count());

        // Verify it was updated, not created
        $this->assertEquals('Product 2', $product->name);
        $this->assertEquals(20.00, $product->price);
    }

    /**
     * Test concurrent upsert operations don't create duplicates
     */
    public function test_concurrent_upsert_does_not_create_duplicates(): void
    {
        $sku = 'TEST-CONCURRENT-001';

        // Simulate concurrent operations with transaction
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

            // If product exists, update it
            if (!$product->wasRecentlyCreated) {
                $product->update([
                    'name' => 'Second Attempt',
                    'price' => 20.00,
                    'stock_quantity' => 2,
                ]);
            }
        });

        // Verify only one product exists
        $this->assertEquals(1, Product::where('sku', $sku)->count());
    }

    /**
     * Test invalid data is rejected
     */
    public function test_rejects_invalid_product_data(): void
    {
        $this->expectException(\Illuminate\Database\QueryException::class);

        // Try to create product without required fields
        Product::create([
            'sku' => 'TEST-INVALID',
            // Missing required fields: name, price, stock_quantity
        ]);
    }

    /**
     * Test CSV import upsert behavior
     */
    public function test_csv_import_upserts_correctly(): void
    {
        // Create import log
        $importLog = ImportLog::create([
            'filename' => 'test_import.csv',
            'status' => 'processing',
            'started_at' => now(),
        ]);

        // Create existing product
        $existingProduct = Product::create([
            'sku' => 'IMPORT-001',
            'name' => 'Original Product',
            'price' => 100.00,
            'stock_quantity' => 10,
        ]);

        // Simulate CSV row with existing SKU
        $row = [
            'sku' => 'IMPORT-001',
            'name' => 'Updated Product',
            'description' => 'Updated via import',
            'price' => '150.00',
            'stock_quantity' => '20',
        ];

        // Process row (this simulates the import service logic)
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

        // Verify product was updated, not duplicated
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

        // Insert initial products
        foreach ($products as $productData) {
            Product::create($productData);
        }

        // Update with mix of existing and new SKUs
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

        // Verify correct counts
        $this->assertEquals(4, Product::count()); // 3 original + 1 new
        
        // Verify updates
        $this->assertDatabaseHas('products', ['sku' => 'BULK-001', 'name' => 'Updated 1']);
        $this->assertDatabaseHas('products', ['sku' => 'BULK-002', 'name' => 'Updated 2']);
        $this->assertDatabaseHas('products', ['sku' => 'BULK-003', 'name' => 'Product 3']); // Unchanged
        $this->assertDatabaseHas('products', ['sku' => 'BULK-004', 'name' => 'New Product']); // New
    }
}
