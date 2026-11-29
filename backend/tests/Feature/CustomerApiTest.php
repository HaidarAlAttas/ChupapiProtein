<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Admin-side customer account module tests, including account deletion and token revocation. */
class CustomerApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($this->admin, 'sanctum');
    }

    public function test_admin_can_create_search_and_delete_customer_account(): void
    {
        $created = $this->postJson('/api/customers', [
            'name' => 'New Customer',
            'email' => 'new-customer@example.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'phone' => '0123456789',
            'shipping_address' => 'Kuala Lumpur',
        ])->assertCreated();

        $customerId = $created->json('id');
        $this->assertDatabaseHas('users', ['id' => $customerId, 'role' => 'customer']);
        $this->getJson('/api/customers/search?keyword=new-customer')->assertOk()->assertJsonCount(1, 'data');

        $this->deleteJson("/api/customers/{$customerId}")->assertOk();
        $this->assertDatabaseMissing('users', ['id' => $customerId]);
    }

    public function test_admin_cannot_create_duplicate_or_invalid_customer(): void
    {
        User::create(['name' => 'Existing', 'email' => 'existing@example.test', 'password' => Hash::make('Password123!'), 'role' => 'customer']);

        $this->postJson('/api/customers', [
            'name' => '', 'email' => 'existing@example.test', 'password' => 'short',
            'password_confirmation' => 'does-not-match',
        ])->assertStatus(422)->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_deleting_customer_revokes_existing_personal_access_tokens(): void
    {
        $customer = User::create([
            'name' => 'Token Customer',
            'email' => 'token-customer@example.test',
            'password' => Hash::make('Password123!'),
            'role' => 'customer',
        ]);
        $token = $customer->createToken('customer-session')->plainTextToken;
        $adminToken = $this->admin->createToken('admin-session')->plainTextToken;

        // setUp() authenticates the administrator for ordinary CRUD tests. Clear that
        // test guard so this case genuinely authenticates using the customer's bearer token.
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/auth/me')->assertOk();

        $this->app['auth']->forgetGuards();
        $this->withToken($adminToken)->deleteJson("/api/customers/{$customer->id}")->assertOk();
        $this->assertDatabaseMissing('users', ['id' => $customer->id]);
        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_type' => User::class,
            'tokenable_id' => $customer->id,
        ]);

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_customer_endpoint_does_not_expose_password_hash(): void
    {
        $customer = User::create(['name' => 'Private Customer', 'email' => 'private@example.test', 'password' => Hash::make('Password123!'), 'role' => 'customer']);
        $this->getJson("/api/customers/{$customer->id}")->assertOk()->assertJsonMissingPath('password');
    }
}
