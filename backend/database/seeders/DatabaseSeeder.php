<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Test user (only created once, so db:seed can be run again safely)
        if (!User::where('email', 'test@example.com')->exists()) {
            User::factory()->create([
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);
        }

        // --- Each member adds ONE line for their module's seeder below ---
        $this->call(CategorySeeder::class); // Category (Haidar)
        $this->call(ProductSeeder::class); // Product (Afif)
        $this->call(InventorySeeder::class); // Inventory (Rayyan) – keep below the Product seeder line
        $this->call(CustomerSeeder::class); // Sample customer accounts for storefront testing
        $this->call(AdminSeeder::class); // Creates an admin only when ADMIN_* variables are configured

    }
}
