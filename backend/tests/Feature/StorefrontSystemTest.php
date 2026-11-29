<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Integration and end-to-end system scenarios for the customer storefront. */
class StorefrontSystemTest extends TestCase
{
    use RefreshDatabase;

    private function customer(string $email = 'buyer@example.test'): User
    {
        return User::create([
            'name' => 'Test Buyer',
            'email' => $email,
            'password' => Hash::make('Password123!'),
            'role' => 'customer',
            'shipping_address' => '12 Jalan Bangi, Kajang, Selangor',
        ]);
    }

    private function productWithStock(int $quantity = 10): array
    {
        $category = Category::create(['name' => 'Protein Powders', 'description' => 'Protein for recovery']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Gold Whey Protein',
            'brand' => 'Fit Brand',
            'price' => 100.00,
            'description' => 'Whey protein for post-workout recovery.',
            'image_url' => 'https://images.example.test/gold-whey.jpg',
        ]);
        $inventory = Inventory::create([
            'product_id' => $product->id,
            'quantity' => $quantity,
            'low_stock_threshold' => 2,
        ]);

        return [$category, $product, $inventory];
    }

    /** Integration INT-01: category and product data are combined in the customer catalogue. */
    public function test_integration_category_product_and_customer_catalogue(): void
    {
        [$category, $product] = $this->productWithStock();
        $customer = $this->customer();
        $token = $customer->createToken('customer-test')->plainTextToken;

        $this->withToken($token)->getJson('/api/catalogue/categories')
            ->assertOk()->assertJsonPath('data.0.name', 'Protein Powders');
        $this->withToken($token)->getJson('/api/catalogue/products?category_id=' . $category->id)
            ->assertOk()->assertJsonPath('0.category.name', 'Protein Powders')
            ->assertJsonPath('0.inventory.quantity', 10);
        $this->withToken($token)->getJson('/api/catalogue/products/' . $product->id)
            ->assertOk()->assertJsonPath('description', 'Whey protein for post-workout recovery.')
            ->assertJsonPath('price', 100);
    }

    /** Integration INT-02: cart, order, payment and inventory update work as one workflow. */
    public function test_integration_cart_checkout_payment_and_stock_update(): void
    {
        [, $product, $inventory] = $this->productWithStock(8);
        $customer = $this->customer();
        $token = $customer->createToken('customer-test')->plainTextToken;

        $this->withToken($token)->postJson('/api/cart/items', ['product_id' => $product->id, 'quantity' => 2])->assertCreated();
        $this->withToken($token)->postJson('/api/checkout', [
            'shipping_address' => '12 Jalan Bangi, Kajang, Selangor',
            'payment_method' => 'demo_card',
        ])->assertCreated()->assertJsonPath('data.total_amount', '200.00');

        $orderId = (int) \App\Models\Order::firstOrFail()->id;
        $this->withToken($token)->postJson("/api/orders/{$orderId}/pay")
            ->assertOk()->assertJsonPath('data.payment.status', 'successful');

        $this->assertSame(6, $inventory->fresh()->quantity);
        $this->withToken($token)->postJson("/api/orders/{$orderId}/pay")->assertOk();
        $this->assertSame(6, $inventory->fresh()->quantity); // retry cannot deduct stock twice
    }

    /** System SYS-01: customer login, catalogue browsing, category search and product details. */
    public function test_system_scenario_1_customer_can_browse_catalogue_and_view_product_details(): void
    {
        [$category, $product] = $this->productWithStock();
        $this->customer();

        $login = $this->postJson('/api/auth/login', [
            'email' => 'buyer@example.test',
            'password' => 'Password123!',
        ])->assertOk();
        $token = $login->json('token');

        $this->withToken($token)->getJson('/api/catalogue/products?category_id=' . $category->id)
            ->assertOk()->assertJsonCount(1)->assertJsonPath('0.name', 'Gold Whey Protein');
        $this->withToken($token)->getJson('/api/catalogue/products/' . $product->id)
            ->assertOk()
            ->assertJsonPath('name', 'Gold Whey Protein')
            ->assertJsonPath('description', 'Whey protein for post-workout recovery.')
            ->assertJsonPath('price', 100)
            ->assertJsonPath('image_url', 'https://images.example.test/gold-whey.jpg');
    }

    /** System SYS-02: customer adds an item, calculates total, checks out and pays successfully. */
    public function test_system_scenario_2_customer_can_purchase_product_and_pay_successfully(): void
    {
        [, $product, $inventory] = $this->productWithStock(10);
        $this->customer();
        $token = $this->postJson('/api/auth/login', [
            'email' => 'buyer@example.test',
            'password' => 'Password123!',
        ])->assertOk()->json('token');

        $this->withToken($token)->postJson('/api/cart/items', ['product_id' => $product->id, 'quantity' => 2])->assertCreated();
        $this->withToken($token)->getJson('/api/cart')->assertOk()->assertJsonPath('data.total', 200);
        $checkout = $this->withToken($token)->postJson('/api/checkout', [
            'shipping_address' => '12 Jalan Bangi, Kajang, Selangor',
            'payment_method' => 'demo_card',
        ])->assertCreated()->assertJsonPath('data.payment.status', 'pending');

        $orderId = $checkout->json('data.id');
        $this->withToken($token)->postJson("/api/orders/{$orderId}/pay")
            ->assertOk()
            ->assertJsonPath('message', 'Payment successful.')
            ->assertJsonPath('data.payment.status', 'successful')
            ->assertJsonPath('data.status', 'processing');

        $this->assertSame(8, $inventory->fresh()->quantity);
        $this->withToken($token)->getJson('/api/cart')->assertOk()->assertJsonPath('data.item_count', 0);
    }

    /** System SYS-03: admin creates a user, user authenticates, admin deletes the account and login fails. */
    public function test_system_scenario_3_admin_creates_deletes_customer_and_deleted_account_cannot_login(): void
    {
        $admin = User::create([
            'name' => 'Store Admin',
            'email' => 'admin@example.test',
            'password' => Hash::make('AdminPassword123!'),
            'role' => 'admin',
        ]);
        $adminToken = $admin->createToken('admin-test')->plainTextToken;

        $created = $this->withToken($adminToken)->postJson('/api/customers', [
            'name' => 'Newly Created Customer',
            'email' => 'new-user@example.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'phone' => '0123456789',
            'shipping_address' => 'Kuala Lumpur',
        ])->assertCreated()->assertJsonPath('role', 'customer');
        $customerId = $created->json('id');

        // Admin signs out before the newly created user signs in.
        $this->withToken($adminToken)->postJson('/api/auth/logout')->assertOk();
        $this->app['auth']->forgetGuards();
        $userLogin = $this->postJson('/api/auth/login', [
            'email' => 'new-user@example.test', 'password' => 'Password123!',
        ])->assertOk()->assertJsonPath('user.role', 'customer');
        $customerToken = $userLogin->json('token');
        $this->withToken($customerToken)->getJson('/api/auth/me')
            ->assertOk()->assertJsonPath('user.email', 'new-user@example.test');
        $this->withToken($customerToken)->postJson('/api/auth/logout')->assertOk();
        $this->app['auth']->forgetGuards();

        // Admin signs in again, deletes the new account, and its token is revoked.
        $adminTokenAgain = $this->postJson('/api/auth/login', [
            'email' => 'admin@example.test', 'password' => 'AdminPassword123!',
        ])->assertOk()->json('token');
        $this->withToken($adminTokenAgain)->deleteJson("/api/customers/{$customerId}")->assertOk();
        $this->assertDatabaseMissing('users', ['id' => $customerId]);
        $this->app['auth']->forgetGuards();
        $this->withToken($customerToken)->getJson('/api/auth/me')->assertUnauthorized();
        $this->postJson('/api/auth/login', [
            'email' => 'new-user@example.test', 'password' => 'Password123!',
        ])->assertUnauthorized();
    }

    public function test_cart_rejects_quantity_above_available_stock(): void
    {
        [, $product] = $this->productWithStock(2);
        $customer = $this->customer();
        $token = $customer->createToken('customer-test')->plainTextToken;

        $this->withToken($token)->postJson('/api/cart/items', ['product_id' => $product->id, 'quantity' => 3])
            ->assertStatus(422)->assertJsonValidationErrors('quantity');
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_customers_cannot_view_or_modify_another_customers_cart_lines(): void
    {
        [, $product] = $this->productWithStock(5);
        $firstCustomer = $this->customer('first@example.test');
        $secondCustomer = $this->customer('second@example.test');
        $firstToken = $firstCustomer->createToken('first-customer')->plainTextToken;
        $secondToken = $secondCustomer->createToken('second-customer')->plainTextToken;

        $this->withToken($firstToken)->postJson('/api/cart/items', ['product_id' => $product->id, 'quantity' => 1])->assertCreated();
        $cartItemId = (int) \App\Models\CartItem::firstOrFail()->id;

        // Reset the cached Sanctum guard before switching to a different customer.
        $this->app['auth']->forgetGuards();
        $this->withToken($secondToken)->getJson('/api/cart')->assertOk()->assertJsonPath('data.item_count', 0);
        $this->withToken($secondToken)->putJson("/api/cart/items/{$cartItemId}", ['quantity' => 2])->assertNotFound();
        $this->withToken($secondToken)->deleteJson("/api/cart/items/{$cartItemId}")->assertNotFound();
    }
}
