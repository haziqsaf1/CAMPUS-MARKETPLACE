<?php

namespace Database\Factories;

use App\Enums\OfferStatus;
use App\Models\Listing;
use App\Models\Offer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Offer> */
class OfferFactory extends Factory
{
    public function definition(): array
    {
        return [
            'listing_id' => Listing::factory(),
            'buyer_id' => User::factory(),
            // Offer 70-100% of the asking price so demo data looks believable.
            'offered_price' => fn (array $attributes) => round(
                (float) (Listing::query()->find($attributes['listing_id'])?->price ?? 20) * fake()->randomFloat(2, 0.7, 1),
                2
            ),
            'note' => fake()->boolean(60)
                ? fake()->randomElement([
                    'Can meet at the library after class?',
                    'Is the price negotiable? I can pick up today.',
                    'Interested! I can collect from your hostel block.',
                    'Would you take this price? Cash on pickup.',
                ])
                : null,
            'status' => OfferStatus::Pending->value,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => ['status' => OfferStatus::Pending->value]);
    }

    public function accepted(): static
    {
        return $this->state(fn () => ['status' => OfferStatus::Accepted->value]);
    }

    public function completed(): static
    {
        return $this->state(fn () => ['status' => OfferStatus::Completed->value]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => ['status' => OfferStatus::Cancelled->value]);
    }
}
