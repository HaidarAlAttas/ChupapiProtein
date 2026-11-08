<?php

/*
|--------------------------------------------------------------------------
| API Routes – ChupapiProtein
|--------------------------------------------------------------------------
| Every route here is prefixed with /api and returns JSON for the React
| frontend. Each member adds their module in their OWN block below and does
| not edit other blocks (see README "Shared files").
|
| Keep each module's "search" route ABOVE its Route::apiResource line,
| otherwise the word "search" is treated as an {id}.
*/

use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\InventoryController;
use Illuminate\Support\Facades\Route;

// --- Project skeleton (Haidar) ---
Route::get('health', HealthController::class);

// --- Category (Haidar) ---
Route::get('categories/search', [CategoryController::class, 'search']);
<<<<<<< HEAD
Route::get('/categories', [CategoryController::class, 'index']);
Route::apiResource('categories', CategoryController::class)->where(['category' => '[0-9]+']);

// --- Product (Afif) ---
Route::apiResource('products', ProductController::class);
=======
Route::apiResource('categories', CategoryController::class)->where(['category' => '[0-9]+']);

// --- Product (Afif) ---
>>>>>>> origin/main

// --- Customer (Thayyib) ---
Route::get('customers/search', [CustomerController::class, 'search']);
Route::apiResource('customers', CustomerController::class);


// --- Inventory (Rayyan) ---
Route::get('inventories/search', [InventoryController::class, 'search']);
Route::get('inventories/product-options', [InventoryController::class, 'productOptions']);
Route::post('inventories/{inventory}/restock', [InventoryController::class, 'restock'])->where('inventory', '[0-9]+');
Route::apiResource('inventories', InventoryController::class)->where(['inventory' => '[0-9]+']);
