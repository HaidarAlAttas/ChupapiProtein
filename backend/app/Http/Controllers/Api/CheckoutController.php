<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Converts the current cart into a pending order and demo payment. */
class CheckoutController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'shipping_address' => ['required', 'string', 'max:500'],
            'payment_method' => ['required', 'in:demo_card'],
        ]);

        $order = DB::transaction(function () use ($request, $data) {
            $items = CartItem::with('product')
                ->where('user_id', $request->user()->id)
                ->lockForUpdate()
                ->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['cart' => ['Your shopping cart is empty.']]);
            }

            $total = 0.0;
            foreach ($items as $item) {
                $inventory = Inventory::where('product_id', $item->product_id)->lockForUpdate()->first();
                if (!$inventory || $inventory->quantity < $item->quantity) {
                    throw ValidationException::withMessages([
                        'stock' => ["Insufficient stock for {$item->product->name}."],
                    ]);
                }
                $total += ((float) $item->product->price * $item->quantity);
            }

            $order = Order::create([
                'user_id' => $request->user()->id,
                'shipping_address' => $data['shipping_address'],
                'total_amount' => round($total, 2),
                'status' => 'pending_payment',
            ]);

            foreach ($items as $item) {
                $unitPrice = (float) $item->product->price;
                $order->items()->create([
                    'product_id' => $item->product_id,
                    'product_name' => $item->product->name,
                    'unit_price' => $unitPrice,
                    'quantity' => $item->quantity,
                    'line_total' => round($unitPrice * $item->quantity, 2),
                ]);
            }

            Payment::create([
                'order_id' => $order->id,
                'amount' => round($total, 2),
                'payment_method' => $data['payment_method'],
                'status' => 'pending',
            ]);

            CartItem::where('user_id', $request->user()->id)->delete();

            return $order;
        });

        return response()->json([
            'message' => 'Checkout completed. Please confirm the demo payment.',
            'data' => $order->load(['items', 'payment']),
        ], 201);
    }
}
