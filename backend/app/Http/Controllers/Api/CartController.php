<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Inventory;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Manages the authenticated customer's persistent shopping cart. */
class CartController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->cartData((int) $request->user()->id)]);
    }

    /** Add a product or increase the quantity of an existing cart line. */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        $userId = (int) $request->user()->id;
        $product = Product::findOrFail($data['product_id']);
        $stock = Inventory::where('product_id', $product->id)->value('quantity');
        $cartItem = CartItem::where('user_id', $userId)->where('product_id', $product->id)->first();
        $newQuantity = ($cartItem?->quantity ?? 0) + (int) $data['quantity'];

        if ($stock === null || $newQuantity > $stock) {
            throw ValidationException::withMessages([
                'quantity' => ['The requested quantity is greater than the available stock.'],
            ]);
        }

        if ($cartItem) {
            $cartItem->update(['quantity' => $newQuantity]);
        } else {
            CartItem::create([
                'user_id' => $userId,
                'product_id' => $product->id,
                'quantity' => (int) $data['quantity'],
            ]);
        }

        return response()->json([
            'message' => 'Product added to cart.',
            'data' => $this->cartData($userId),
        ], 201);
    }

    /** Change the quantity of a cart line owned by the current customer. */
    public function update(Request $request, int $cartItem): JsonResponse
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:100']]);
        $item = CartItem::where('user_id', $request->user()->id)->findOrFail($cartItem);
        $stock = Inventory::where('product_id', $item->product_id)->value('quantity');

        if ($stock === null || $data['quantity'] > $stock) {
            throw ValidationException::withMessages([
                'quantity' => ['The requested quantity is greater than the available stock.'],
            ]);
        }

        $item->update(['quantity' => (int) $data['quantity']]);

        return response()->json(['message' => 'Cart quantity updated.', 'data' => $this->cartData((int) $request->user()->id)]);
    }

    /** Remove one cart line belonging to the authenticated customer. */
    public function destroy(Request $request, int $cartItem): JsonResponse
    {
        $item = CartItem::where('user_id', $request->user()->id)->findOrFail($cartItem);
        $item->delete();

        return response()->json(['message' => 'Product removed from cart.', 'data' => $this->cartData((int) $request->user()->id)]);
    }

    /** Build a cart response from current product prices; totals are never trusted from React. */
    private function cartData(int $userId): array
    {
        $items = CartItem::with(['product.category', 'product.inventory'])
            ->where('user_id', $userId)->orderBy('id')->get()
            ->map(function (CartItem $item) {
                $unitPrice = (float) $item->product->price;
                return [
                    'id' => $item->id,
                    'product_id' => $item->product_id,
                    'quantity' => $item->quantity,
                    'unit_price' => round($unitPrice, 2),
                    'line_total' => round($unitPrice * $item->quantity, 2),
                    'product' => $item->product,
                ];
            });

        return [
            'items' => $items,
            'item_count' => $items->sum('quantity'),
            'total' => round($items->sum('line_total'), 2),
        ];
    }
}
