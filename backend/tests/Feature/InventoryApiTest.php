<?php

/**
 * Feature tests for the Inventory API (create, search, edit, delete, display, restock)
 * and the Inventory model methods restock(), decrementStock() and isLowStock().
 * Run with: php artisan test --filter=InventoryApiTest
 * Author: Rayyan Bin Abdul Rahman
 */

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use App\Models\Inventory;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin, 'sanctum');
    }

    /** Make a product to attach stock to. */
    private function makeProduct(string $name, string $brand = 'USN'): Product
    {
        $category = Category::firstOrCreate(['name' => 'Protein Powders']);

        return Product::create([
            'category_id' => $category->id,
            'name'        => $name,
            'brand'       => $brand,
            'price'       => 99.90,
        ]);
    }

    public function test_create_saves_a_stock_record(): void
    {
        $product = $this->makeProduct('Whey Chocolate');

        $this->postJson('/api/inventories', ['product_id' => $product->id, 'quantity' => 20, 'low_stock_threshold' => 5])
            ->assertCreated()
            ->assertJsonPath('data.quantity', 20)
            ->assertJsonPath('data.product.name', 'Whey Chocolate')
            ->assertJsonPath('data.is_low_stock', false);
    }

    public function test_create_rejects_invalid_input_and_duplicate_products(): void
    {
        $product = $this->makeProduct('Whey Vanilla');
        Inventory::create(['product_id' => $product->id, 'quantity' => 10, 'low_stock_threshold' => 5]);

        $this->postJson('/api/inventories', ['product_id' => 999, 'quantity' => -1, 'low_stock_threshold' => 'abc'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['product_id', 'quantity', 'low_stock_threshold']);
        $this->postJson('/api/inventories', ['product_id' => $product->id, 'quantity' => 5, 'low_stock_threshold' => 5])
            ->assertStatus(422)
            ->assertJsonValidationErrors('product_id');
    }

    public function test_search_by_name_and_low_stock_and_reports_not_found(): void
    {
        $whey = $this->makeProduct('Whey Strawberry');
        $creatine = $this->makeProduct('Creatine Mono', 'MMX');
        Inventory::create(['product_id' => $whey->id, 'quantity' => 50, 'low_stock_threshold' => 5]);
        Inventory::create(['product_id' => $creatine->id, 'quantity' => 2, 'low_stock_threshold' => 5]);

        $this->getJson('/api/inventories/search?keyword=whey')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/inventories/search?keyword=mmx')->assertOk()->assertJsonPath('data.0.product.name', 'Creatine Mono');
        $this->getJson('/api/inventories/search?low_stock_only=1')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.is_low_stock', true);
        $this->getJson('/api/inventories/search?keyword=yoga')->assertNotFound()
            ->assertJsonPath('message', 'No stock record found for "yoga".');
        $this->getJson('/api/inventories/search')->assertStatus(422);
    }

    public function test_edit_returns_before_and_after(): void
    {
        $product = $this->makeProduct('Mass Gainer');
        $inventory = Inventory::create(['product_id' => $product->id, 'quantity' => 10, 'low_stock_threshold' => 5]);

        $this->putJson("/api/inventories/{$inventory->id}", ['product_id' => $product->id, 'quantity' => 3, 'low_stock_threshold' => 5])
            ->assertOk()
            ->assertJsonPath('data.before.quantity', 10)
            ->assertJsonPath('data.after.quantity', 3)
            ->assertJsonPath('data.after.is_low_stock', true);
    }

    public function test_restock_adds_units_and_rejects_bad_amounts(): void
    {
        $product = $this->makeProduct('BCAA');
        $inventory = Inventory::create(['product_id' => $product->id, 'quantity' => 4, 'low_stock_threshold' => 5]);

        $this->postJson("/api/inventories/{$inventory->id}/restock", ['amount' => 16])
            ->assertOk()
            ->assertJsonPath('data.quantity', 20);
        $this->postJson("/api/inventories/{$inventory->id}/restock", ['amount' => 0])
            ->assertStatus(422)->assertJsonValidationErrors('amount');
        $this->postJson('/api/inventories/999/restock', ['amount' => 5])->assertNotFound();
    }

    public function test_delete_removes_the_record_and_missing_ids_return_404(): void
    {
        $product = $this->makeProduct('Pre-Workout');
        $inventory = Inventory::create(['product_id' => $product->id, 'quantity' => 8, 'low_stock_threshold' => 5]);

        $this->deleteJson("/api/inventories/{$inventory->id}")->assertOk()->assertJsonPath('data.product.name', 'Pre-Workout');
        $this->assertDatabaseMissing('inventories', ['id' => $inventory->id]);
        $this->deleteJson("/api/inventories/{$inventory->id}")->assertNotFound();
        $this->assertDatabaseHas('products', ['id' => $product->id]); // the product itself stays
    }

    public function test_product_options_marks_products_that_already_have_stock(): void
    {
        $whey = $this->makeProduct('Whey Vanilla');
        $this->makeProduct('BCAA', 'Fitfirst');
        Inventory::create(['product_id' => $whey->id, 'quantity' => 10, 'low_stock_threshold' => 5]);

        $this->getJson('/api/inventories/product-options')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'BCAA')
            ->assertJsonPath('data.0.has_stock', false)
            ->assertJsonPath('data.1.has_stock', true);
    }

    public function test_model_methods_restock_decrement_and_low_stock(): void
    {
        $product = $this->makeProduct('Protein Bar');
        $inventory = Inventory::create(['product_id' => $product->id, 'quantity' => 6, 'low_stock_threshold' => 5]);

        $this->assertFalse($inventory->isLowStock());
        $inventory->decrementStock(1);
        $this->assertTrue($inventory->isLowStock());   // 5 <= 5
        $inventory->decrementStock(100);
        $this->assertSame(0, $inventory->getQuantity()); // never below 0
        $inventory->restock(10);
        $this->assertSame(10, $inventory->fresh()->getQuantity());
    }
}
