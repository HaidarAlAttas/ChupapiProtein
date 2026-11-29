<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Tests registration, token authentication, logout and role-based access middleware. */
class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_customer_and_issues_token(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Test Customer',
            'email' => 'customer@example.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'admin', // ignored because role is assigned by the server
        ])->assertCreated()->assertJsonPath('user.role', 'customer');

        $this->assertNotEmpty($response->json('token'));
        $this->assertDatabaseHas('users', ['email' => 'customer@example.test', 'role' => 'customer']);
        $this->assertArrayNotHasKey('password', $response->json('user'));
    }

    public function test_login_rejects_invalid_credentials_and_accepts_correct_credentials(): void
    {
        User::create(['name' => 'Customer', 'email' => 'customer@example.test', 'password' => Hash::make('Password123!'), 'role' => 'customer']);

        $this->postJson('/api/auth/login', ['email' => 'customer@example.test', 'password' => 'wrong-password'])
            ->assertUnauthorized();

        $response = $this->postJson('/api/auth/login', ['email' => 'customer@example.test', 'password' => 'Password123!'])
            ->assertOk()->assertJsonPath('user.role', 'customer');
        $this->assertNotEmpty($response->json('token'));
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $user = User::create(['name' => 'Customer', 'email' => 'customer@example.test', 'password' => Hash::make('Password123!'), 'role' => 'customer']);
        $token = $user->createToken('test-session')->plainTextToken;

        $this->withToken($token)->getJson('/api/auth/me')->assertOk();
        $this->withToken($token)->postJson('/api/auth/logout')->assertOk();

        // Each simulated HTTP request must resolve the bearer token afresh.
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();
        $tokenId = (int) explode('|', $token, 2)[0];
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $tokenId]);
    }

    public function test_admin_routes_reject_guests_and_customer_accounts(): void
    {
        $this->getJson('/api/categories')->assertUnauthorized();

        $customer = User::factory()->create(['role' => 'customer']);
        $this->actingAs($customer, 'sanctum')->getJson('/api/categories')->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin, 'sanctum')->getJson('/api/categories')->assertOk();
    }

    public function test_auth_login_is_rate_limited_after_five_attempts(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/auth/login', ['email' => 'missing@example.test', 'password' => 'invalid'])
                ->assertUnauthorized();
        }

        $this->postJson('/api/auth/login', ['email' => 'missing@example.test', 'password' => 'invalid'])
            ->assertStatus(429);
    }

    public function test_customer_routes_reject_administrators(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin, 'sanctum')->getJson('/api/catalogue/products')->assertForbidden();
    }
}
