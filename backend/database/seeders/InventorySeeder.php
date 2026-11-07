<?php

/**
 * InventorySeeder – gives every product a sample stock record, with a few
 * products below their threshold so the LOW STOCK label can be seen.
 * Products that already have a stock record are skipped, so it is safe to run again.
 *
 * Run with: php artisan db:seed --class=InventorySeeder
 * Author: Rayyan Bin Abdul Rahman
 */

namespace Database\Seeders;

use App\Models\Inventory;
use App\Models\Product;
use Illuminate\Database\Seeder;

class InventorySeeder extends Seeder
{
    /** Sample quantities, used in turn; 3 and 0 show as LOW STOCK. */
    private const SAMPLE_QUANTITIES = [40, 25, 3, 60, 12, 0, 18, 33];

    /** Create a stock record for each product that does not have one yet. */
    public function run(): void
    {
        $products = Product::orderBy('id')->get();

        if ($products->isEmpty()) {
            $this->command?->warn('No products found – run the Product seeder first.');
            return;
        }

        foreach ($products->values() as $index => $product) {
            Inventory::firstOrCreate(
                ['product_id' => $product->id],
                [
                    'quantity'            => self::SAMPLE_QUANTITIES[$index % count(self::SAMPLE_QUANTITIES)],
                    'low_stock_threshold' => 5,
                ]
            );
        }
    }
}
