<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Module tests for product management, searching, category filtering and defensive validation. */
class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'admin']), 'sanctum');
    }

    private function category(): Category
    {
        return Category::create(['name' => 'Protein Powders']);
    }

    public function test_admin_can_create_and_view_product_details(): void
    {
        $category = $this->category();
        $response = $this->postJson('/api/products', [
            'category_id' => $category->id,
            'name' => 'Whey Isolate',
            'brand' => 'Fit Brand',
            'price' => 199.90,
            'description' => 'A protein supplement.',
            'image_url' => 'https://images.example.test/whey.jpg',
        ])->assertCreated()->assertJsonPath('category.id', $category->id);

        $productId = $response->json('id');
        $this->getJson("/api/products/{$productId}")
            ->assertOk()
            ->assertJsonPath('name', 'Whey Isolate')
            ->assertJsonPath('description', 'A protein supplement.')
            ->assertJsonPath('price', 199.9);
    }

    public function test_product_search_and_category_filter_return_matching_products(): void
    {
        $category = $this->category();
        Product::create(['category_id' => $category->id, 'name' => 'Whey Chocolate', 'brand' => 'Fit Brand', 'price' => 120]);
        Product::create(['category_id' => $category->id, 'name' => 'Creatine Mono', 'brand' => 'Power Co', 'price' => 80]);

        $this->getJson('/api/products?keyword=whey')->assertOk()->assertJsonCount(1);
        $this->getJson('/api/products?category_id=' . $category->id)->assertOk()->assertJsonCount(2);
    }

    public function test_product_validation_rejects_invalid_category_price_and_image_url(): void
    {
        $this->postJson('/api/products', [
            'category_id' => 999,
            'name' => '',
            'brand' => 'Brand',
            'price' => -10,
            'image_url' => 'not-a-url',
        ])->assertStatus(422)->assertJsonValidationErrors(['category_id', 'name', 'price', 'image_url']);
    }

    public function test_admin_can_update_and_delete_product(): void
    {
        $product = Product::create([
            'category_id' => $this->category()->id,
            'name' => 'Old Whey',
            'brand' => 'Old Brand',
            'price' => 100,
        ]);

        $this->putJson("/api/products/{$product->id}", [
            'category_id' => $product->category_id,
            'name' => 'New Whey',
            'brand' => 'New Brand',
            'price' => 150,
        ])->assertOk()->assertJsonPath('name', 'New Whey');

        $this->deleteJson("/api/products/{$product->id}")->assertOk();
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_local_product_image_path_is_resolved_to_the_backend_url(): void
    {
        $product = new Product();
        $product->setRawAttributes(['image_url' => '/images/products/usn-vanilla.jpg']);

        $this->assertStringEndsWith('/images/products/usn-vanilla.jpg', $product->image_url);
    }
}
