<?php

/**
 * CategorySeeder – adds the six store categories from the pre-construction report.
 * Run with: php artisan db:seed
 * Author: Syed Muhammad Haidar
 */

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Protein Powders'       => 'Whey, plant and casein protein for daily protein intake and muscle recovery.',
            'Protein Bars & Snacks' => 'Protein bars, cookies and ready-to-drink shakes for protein on the go.',
            'Pre-Workout'           => 'Pre-workout powders and energy drinks for focus before training.',
            'Mass Gainers'          => 'High-calorie gainers for weight gain and bulking.',
            'Recovery & Health'     => 'Creatine, BCAA and vitamins for recovery and general health.',
            'Accessories'           => 'Shaker bottles and containers for preparing supplements.',
        ];

        foreach ($categories as $name => $description) {
            Category::updateOrCreate(['name' => $name], ['description' => $description]);
        }
    }
}
