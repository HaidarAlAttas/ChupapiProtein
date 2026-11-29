<?php

/**
 * Feature tests for the Category API (create, search, edit, delete, display).
 * Run with: php artisan test --filter=CategoryApiTest
 * Author: Syed Muhammad Haidar
 */

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin, 'sanctum');
    }

    public function test_create_saves_a_category(): void
    {
        $this->postJson('/api/categories', ['name' => '  Vegan Protein ', 'description' => 'Plant based'])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Vegan Protein');

        $this->assertDatabaseHas('categories', ['name' => 'Vegan Protein']);
    }

    public function test_create_rejects_empty_and_duplicate_names(): void
    {
        Category::create(['name' => 'Pre-Workout']);

        $this->postJson('/api/categories', ['name' => ''])->assertStatus(422)->assertJsonValidationErrors('name');
        $this->postJson('/api/categories', ['name' => 'Pre-Workout'])->assertStatus(422)->assertJsonValidationErrors('name');
    }

    public function test_search_finds_matches_and_reports_not_found(): void
    {
        Category::create(['name' => 'Protein Powders', 'description' => 'Whey and casein']);
        Category::create(['name' => 'Accessories', 'description' => 'Shakers']);

        $this->getJson('/api/categories/search?keyword=protein')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/categories/search?keyword=yoga')->assertNotFound()
            ->assertJsonPath('message', 'No category found matching "yoga".');
    }

    public function test_edit_returns_before_and_after(): void
    {
        $category = Category::create(['name' => 'Vegan Protein', 'description' => 'Old']);

        $this->putJson("/api/categories/{$category->id}", ['name' => 'Plant Protein', 'description' => 'New'])
            ->assertOk()
            ->assertJsonPath('data.before.name', 'Vegan Protein')
            ->assertJsonPath('data.after.name', 'Plant Protein');
    }

    public function test_delete_removes_the_category_and_missing_ids_return_404(): void
    {
        $category = Category::create(['name' => 'Accessories']);

        $this->deleteJson("/api/categories/{$category->id}")->assertOk()->assertJsonPath('data.name', 'Accessories');
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
        $this->deleteJson("/api/categories/{$category->id}")->assertNotFound();
    }
}
