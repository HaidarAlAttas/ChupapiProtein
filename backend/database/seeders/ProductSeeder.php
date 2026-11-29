<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

/** Creates repeatable catalogue examples using product images bundled with the backend. */
class ProductSeeder extends Seeder
{
    public function run(): void
    {
        // Rename the three original sample rows in-place when upgrading an existing database.
        // This preserves their product IDs and any related inventory records.
        $legacyRows = [
            'Gold Standard 100% Whey' => ['name' => 'USN Hardcore Whey GH Vanilla', 'brand' => 'USN'],
            'Impact Whey Protein' => ['name' => 'FitFirst Protein Powder', 'brand' => 'FitFirst'],
            'Monohydrate Creatine Powder' => ['name' => 'MMX Creatine Powder', 'brand' => 'MMX'],
        ];

        foreach ($legacyRows as $oldName => $newValues) {
            Product::where('name', $oldName)->update($newValues);
        }

        $products = [
            [
                'name' => 'USN Hardcore Whey GH Vanilla',
                'brand' => 'USN',
                'category' => 'Protein Powders',
                'price' => 249.99,
                'description' => 'Vanilla whey protein powder to support daily protein intake and post-workout recovery.',
                'image_url' => '/images/products/usn-vanilla.jpg',
            ],
            [
                'name' => 'FitFirst Protein Powder',
                'brand' => 'FitFirst',
                'category' => 'Protein Powders',
                'price' => 189.50,
                'description' => 'FitFirst protein powder for convenient protein intake after training.',
                'image_url' => '/images/products/fitfirst-protein.jpg',
            ],
            [
                'name' => 'MMX Creatine Powder',
                'brand' => 'MMX',
                'category' => 'Recovery & Health',
                'price' => 85.00,
                'description' => 'Creatine monohydrate powder for strength and high-intensity training support.',
                'image_url' => '/images/products/mmx-creatine.jpg',
            ],
        ];

        foreach ($products as $product) {
            $categoryId = Category::where('name', $product['category'])->value('id');
            if (!$categoryId) {
                $this->command?->warn("Skipped {$product['name']}: category '{$product['category']}' was not found.");
                continue;
            }

            Product::updateOrCreate(
                ['name' => $product['name'], 'brand' => $product['brand']],
                [
                    'category_id' => $categoryId,
                    'price' => $product['price'],
                    'description' => $product['description'],
                    'image_url' => $product['image_url'],
                ]
            );
        }
    }
}
