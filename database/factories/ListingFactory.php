<?php

namespace Database\Factories;

use App\Enums\ListingCondition;
use App\Enums\ListingStatus;
use App\Models\Category;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Listing> */
class ListingFactory extends Factory
{
    /** [title, description, min price, max price] - realistic campus items for the demo data. */
    private const CATALOG = [
        ['Advance Web Programming Guide', 'Used textbook for SPG 0553. Includes notes on Eloquent relationships, Blade templating and migrations.', 15, 40],
        ['Logitech Wireless Mouse M330', 'Silent click mouse. Perfectly working, battery included. Ideal for hostel studying.', 20, 35],
        ['Iced Coffee Cold Brew Packets (Set of 3)', 'Freshly brewed home iced coffee delivered near Dorm Block C. Fast pickup.', 8, 15],
        ['Casio FX-570 Scientific Calculator', 'Used for one semester. Cover included, all functions working.', 25, 45],
        ['Foldable Study Desk', 'Light foldable desk, fits hostel rooms. Small scratch on one corner.', 30, 60],
        ['Baju Kurung Set (Size M)', 'Worn twice for convocation week. Dry-cleaned and ready to go.', 35, 80],
        ['Resume and Portfolio Review', 'Senior student offers a 30-minute resume check for internship applications.', 10, 25],
        ['Arduino Uno Starter Kit', 'Includes breadboard, jumper wires, sensors and LEDs. Great for IoT subjects.', 40, 90],
        ['Mini Desk Fan (USB)', 'Quiet three-speed fan, works with a power bank.', 10, 22],
        ['Python Tutoring (per hour)', 'Beginner-friendly Python and C tutoring. Can meet at the library.', 15, 30],
        ['Homemade Brownies (Box of 6)', 'Fudgy brownies baked fresh to order. Pre-order one day ahead.', 12, 20],
        ['Mechanical Keyboard (Blue Switch)', 'Compact 87-key keyboard, includes keycap puller.', 70, 150],
    ];

    public function definition(): array
    {
        [$title, $description, $min, $max] = fake()->randomElement(self::CATALOG);

        return [
            'user_id' => User::factory(),
            'category_id' => Category::factory(),
            'title' => $title,
            'description' => $description,
            'price' => fake()->randomFloat(2, $min, $max),
            'condition' => fake()->randomElement(ListingCondition::cases())->value,
            'status' => ListingStatus::Available->value,
        ];
    }

    public function available(): static
    {
        return $this->state(fn () => ['status' => ListingStatus::Available->value]);
    }

    public function reserved(): static
    {
        return $this->state(fn () => ['status' => ListingStatus::Reserved->value]);
    }

    public function sold(): static
    {
        return $this->state(fn () => ['status' => ListingStatus::Sold->value]);
    }
}
