<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * Task A: Basic Product Upsert Operations
 * Tests for creating, updating, and preventing duplicate products
 */
class ProductUpsertTaskATest extends TestCase
{
    use RefreshDatabase;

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

        $this->assertDatabaseMissing('products', ['sku' => 'TEST-001']);

        $product = Product::create($productData);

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
        $product = Product::create([
            'sku' => 'TEST-002',
            'name' => 'Original Name',
            'description' => 'Original Description',
            'price' => 50.00,
            'stock_quantity' => 5,
        ]);

        $originalId = $product->id;

        $updatedProduct = Product::where('sku', 'TEST-002')->first();
        $updatedProduct->update([
            'name' => 'Updated Name',
            'price' => 75.00,
            'stock_quantity' => 15,
        ]);

        $this->assertEquals(1, Product::where('sku', 'TEST-002')->count());
        $this->assertEquals($originalId, $updatedProduct->id);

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
        Product::create([
            'sku' => 'TEST-003',
            'name' => 'Product 1',
            'price' => 10.00,
            'stock_quantity' => 1,
        ]);

        $product = Product::updateOrCreate(
            ['sku' => 'TEST-003'],
            [
                'name' => 'Product 2',
                'price' => 20.00,
                'stock_quantity' => 2,
            ]
        );

        $this->assertEquals(1, Product::where('sku', 'TEST-003')->count());
        $this->assertEquals('Product 2', $product->name);
        $this->assertEquals(20.00, $product->price);
    }

    /**
     * Test invalid data is rejected
     */
    public function test_rejects_invalid_product_data(): void
    {
        $this->expectException(\Illuminate\Database\QueryException::class);

        Product::create([
            'sku' => 'TEST-INVALID',
        ]);
    }
}
