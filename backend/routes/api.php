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

use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\CustomerController;
use Illuminate\Support\Facades\Route;

// --- Project skeleton (Haidar) ---
Route::get('health', HealthController::class);

// --- Category (Haidar) ---

// --- Product (Afif) ---

// --- Customer (Thayyib) ---
Route::get('customers/search', [CustomerController::class, 'search']);
Route::apiResource('customers', CustomerController::class);


// --- Inventory (Rayyan) ---
