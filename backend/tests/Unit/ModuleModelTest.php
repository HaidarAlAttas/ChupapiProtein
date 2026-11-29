<?php

namespace Tests\Unit;

use App\Models\Category;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\User;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/** Small isolated tests for model behaviour across the existing project modules. */
class ModuleModelTest extends TestCase
{
    public function test_category_setters_trim_input(): void
    {
        $category = new Category();
        $category->setName('  Protein Powders  ');
        $category->setDescription('  Whey and casein  ');

        $this->assertSame('Protein Powders', $category->getName());
        $this->assertSame('Whey and casein', $category->getDescription());
    }

    public function test_product_normalizes_name_brand_and_price(): void
    {
        $product = new Product(['name' => '  whey isolate ', 'brand' => ' fit brand ', 'price' => '25.50']);

        $this->assertSame('Whey Isolate', $product->name);
        $this->assertSame('Fit Brand', $product->brand);
        $this->assertSame(25.5, $product->price);
    }

    public function test_inventory_computes_low_stock_and_rejects_negative_values(): void
    {
        $inventory = new Inventory();
        $inventory->setRawAttributes(['quantity' => 4, 'low_stock_threshold' => 5]);
        $this->assertTrue($inventory->isLowStock());

        $this->expectException(InvalidArgumentException::class);
        $inventory->setQuantity(-1);
    }

    public function test_cart_item_casts_quantity_to_integer(): void
    {
        $item = new CartItem();
        $item->setRawAttributes(['quantity' => '3']);

        $this->assertSame(3, $item->quantity);
    }

    public function test_order_and_payment_keep_two_decimal_amounts(): void
    {
        $order = new Order();
        $order->setRawAttributes(['total_amount' => '120.50']);
        $payment = new Payment();
        $payment->setRawAttributes(['amount' => '120.50']);
        $line = new OrderItem();
        $line->setRawAttributes(['unit_price' => '60.25', 'line_total' => '120.50', 'quantity' => '2']);

        $this->assertSame('120.50', $order->total_amount);
        $this->assertSame('120.50', $payment->amount);
        $this->assertSame('60.25', $line->unit_price);
        $this->assertSame(2, $line->quantity);
    }

    public function test_user_phone_and_address_setters_keep_customer_profile_values(): void
    {
        $user = new User();
        $user->setPhone('0123456789');
        $user->setShippingAddress('Kajang, Selangor');

        $this->assertSame('0123456789', $user->getPhone());
        $this->assertSame('Kajang, Selangor', $user->getShippingAddress());
    }
}
