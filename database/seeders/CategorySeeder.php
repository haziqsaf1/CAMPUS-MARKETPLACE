<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['name' => 'Books & Notes', 'slug' => 'books-notes'],
            ['name' => 'Electronics', 'slug' => 'electronics'],
            ['name' => 'Clothing & Accessories', 'slug' => 'clothing-accessories'],
            ['name' => 'Hostel & Living', 'slug' => 'hostel-living'],
            ['name' => 'Sports & Recreation', 'slug' => 'sports-recreation'],
            ['name' => 'Other', 'slug' => 'other'],
        ] as $category) {
            Category::firstOrCreate(['slug' => $category['slug']], ['name' => $category['name']]);
        }
    }
}
