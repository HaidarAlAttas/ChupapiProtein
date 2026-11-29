<?php

/*
|--------------------------------------------------------------------------
| API Routes – ChupapiProtein
|--------------------------------------------------------------------------
| The React application calls this JSON API through the Vite /api proxy.
| Public routes are limited to health checks and authentication entry points.
| Admin and customer routes require a Sanctum bearer token and the matching role.
*/

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\InventoryController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

// --- Public system status and authentication ---
Route::get('health', HealthController::class);
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:5,1');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
    });
});

// --- Admin modules: existing CRUD pages are restricted to administrators ---
Route::middleware(['auth:sanctum', 'role:admin'])->group(function () {
    // Category (Haidar)
    Route::get('categories/search', [CategoryController::class, 'search']);
    Route::apiResource('categories', CategoryController::class)->where(['category' => '[0-9]+']);

    // Product (Afif)
    Route::get('products/search', [ProductController::class, 'search']);
    Route::apiResource('products', ProductController::class);

    // Customer (Thayyib)
    Route::get('customers/search', [CustomerController::class, 'search']);
    Route::apiResource('customers', CustomerController::class);

    // Inventory (Rayyan)
    Route::get('inventories/search', [InventoryController::class, 'search']);
    Route::get('inventories/product-options', [InventoryController::class, 'productOptions']);
    Route::post('inventories/{inventory}/restock', [InventoryController::class, 'restock'])
        ->where('inventory', '[0-9]+');
    Route::apiResource('inventories', InventoryController::class)->where(['inventory' => '[0-9]+']);
});

// --- Customer storefront and purchasing workflow ---
Route::middleware(['auth:sanctum', 'role:customer'])->group(function () {
    Route::get('catalogue/categories', [CategoryController::class, 'index']);
    Route::get('catalogue/products', [ProductController::class, 'index']);
    Route::get('catalogue/products/{product}', [ProductController::class, 'show']);

    Route::get('cart', [CartController::class, 'index']);
    Route::post('cart/items', [CartController::class, 'store']);
    Route::put('cart/items/{cartItem}', [CartController::class, 'update'])->where('cartItem', '[0-9]+');
    Route::delete('cart/items/{cartItem}', [CartController::class, 'destroy'])->where('cartItem', '[0-9]+');

    Route::post('checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1');
    Route::get('orders', [OrderController::class, 'index']);
    Route::get('orders/{order}', [OrderController::class, 'show'])->where('order', '[0-9]+');
    Route::post('orders/{order}/pay', [PaymentController::class, 'pay'])
        ->where('order', '[0-9]+')->middleware('throttle:10,1');
});
