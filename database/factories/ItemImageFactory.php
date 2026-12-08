<?php

namespace Database\Factories;

use App\Models\ItemImage;
use App\Models\Listing;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ItemImage> */
class ItemImageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'listing_id' => Listing::factory(),
            // Created on disk by DatabaseSeeder::seedPlaceholderImages() (needs `php artisan storage:link`).
            'image_path' => 'listings/seed/placeholder-'.fake()->numberBetween(1, 3).'.png',
        ];
    }
}
