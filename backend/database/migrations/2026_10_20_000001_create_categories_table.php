<?php

/**
 * Creates the "categories" table (UC-10 Manage Product Categories).
 * Author: Syed Muhammad Haidar
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Run the migration: create the table. */
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();                                   // int id
            $table->string('name', 100)->unique();          // string name
            $table->string('description', 500)->nullable(); // string description
            $table->timestamps();                           // created_at, updated_at
        });
    }

    /** Undo the migration: drop the table. */
    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
