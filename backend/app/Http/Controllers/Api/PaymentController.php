<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Simulates an online payment and deducts stock once after successful payment. */
class PaymentController extends Controller
{
    public function pay(Request $request, int $order): JsonResponse
    {
        $result = DB::transaction(function () use ($request, $order) {
            $orderRecord = Order::where('user_id', $request->user()->id)
                ->lockForUpdate()->findOrFail($order);
            $payment = Payment::where('order_id', $orderRecord->id)->lockForUpdate()->firstOrFail();

            // Repeated payment requests must not deduct stock a second time.
            if ($payment->status === 'successful') {
                return ['already_paid' => true, 'order' => $orderRecord->load(['items', 'payment'])];
            }

            if ($orderRecord->status !== 'pending_payment') {
                throw ValidationException::withMessages(['order' => ['This order cannot be paid in its current status.']]);
            }

            $items = $orderRecord->items()->get();
            foreach ($items as $item) {
                if (!$item->product_id) {
                    throw ValidationException::withMessages(['stock' => ["{$item->product_name} is no longer available."]]);
                }

                $inventory = Inventory::where('product_id', $item->product_id)->lockForUpdate()->first();
                if (!$inventory || $inventory->quantity < $item->quantity) {
                    throw ValidationException::withMessages(['stock' => ["Insufficient stock for {$item->product_name}."]]);
                }
            }

            // Stock is deducted only after every line has passed validation.
            foreach ($items as $item) {
                $inventory = Inventory::where('product_id', $item->product_id)->lockForUpdate()->firstOrFail();
                $inventory->quantity = $inventory->quantity - $item->quantity;
                $inventory->save();
            }

            $payment->update([
                'status' => 'successful',
                'transaction_reference' => 'DEMO-' . strtoupper(Str::random(12)),
                'paid_at' => now(),
            ]);
            $orderRecord->update(['status' => 'processing']);

            return ['already_paid' => false, 'order' => $orderRecord->fresh()->load(['items', 'payment'])];
        });

        return response()->json([
            'message' => $result['already_paid'] ? 'Payment was already completed.' : 'Payment successful.',
            'data' => $result['order'],
        ]);
    }
}
