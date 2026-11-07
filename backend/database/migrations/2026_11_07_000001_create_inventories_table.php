<?php

/**
 * Creates the "inventories" table (UC-11 Manage Inventory Levels).
 * Each product has at most one inventory record holding its stock level.
 *
 * Needs the "products" table (Afif's Product module) to exist first.
 *
 * Author: Rayyan Bin Abdul Rahman
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Run the migration: create the table. */
    public function up(): void
    {
        Schema::create('inventories', function (Blueprint $table) {
            $table->id();                                                  // int id
            $table->foreignId('product_id')                                // int product_id
                ->unique()                                                 // one stock record per product
                ->constrained()                                            // must be a real product
                ->cascadeOnDelete();                                       // deleting a product removes its stock record
            $table->unsignedInteger('quantity')->default(0);               // int quantity (never negative)
            $table->unsignedInteger('low_stock_threshold')->default(5);    // int lowStockThreshold
            $table->timestamps();                                          // created_at, updated_at
        });
    }

    /** Undo the migration: drop the table. */
    public function down(): void
    {
        Schema::dropIfExists('inventories');
    }
};
