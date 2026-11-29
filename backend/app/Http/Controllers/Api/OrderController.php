<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Returns only orders owned by the authenticated customer. */
class OrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $orders = Order::with(['items', 'payment'])
            ->where('user_id', $request->user()->id)
            ->latest()->get();

        return response()->json(['data' => $orders]);
    }

    public function show(Request $request, int $order): JsonResponse
    {
        $record = Order::with(['items', 'payment'])
            ->where('user_id', $request->user()->id)
            ->findOrFail($order);

        return response()->json(['data' => $record]);
    }
}
