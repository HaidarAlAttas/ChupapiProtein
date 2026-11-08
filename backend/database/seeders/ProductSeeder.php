<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        Product::insert([
            [
                'category_id' => 1,
                'name'        => 'Gold Standard 100% Whey',
                'brand'       => 'Optimum Nutrition',
                'price'       => 249.99,
                'description' => 'The world’s best-selling whey protein powder supporting muscle recovery.',
                'image_url'   => 'https://example.com/images/on-whey.jpg',
                'created_at'  => now(),
                'updated_at'  => now(),
            ],
            [
                'category_id' => 1,
                'name'        => 'Impact Whey Protein',
                'brand'       => 'Myprotein',
                'price'       => 189.50,
                'description' => 'Premium whey packed with 21g of protein per serving.',
                'image_url'   => 'https://example.com/images/impact-whey.jpg',
                'created_at'  => now(),
                'updated_at'  => now(),
            ],
            [
                'category_id' => 2,
                'name'        => 'Monohydrate Creatine Powder',
                'brand'       => 'MuscleTech',
                'price'       => 85.00,
                'description' => 'HPLC-tested micronized creatine powder to boost athletic performance.',
                'image_url'   => 'https://example.com/images/creatine.jpg',
                'created_at'  => now(),
                'updated_at'  => now(),
            ],
        ]);
    }
}