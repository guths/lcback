<?php

namespace Database\Factories;

use App\Enums\AuctionType;
use App\Enums\OccupationStatus;
use App\Enums\PaymentMethod;
use App\Enums\PropertyType;
use App\Models\Address;
use App\Models\Seller;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Property>
 */
class PropertyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startDate = fake()->dateTimeBetween('now', '+30 days');
        $endDate = fake()->dateTimeBetween($startDate, '+60 days');

        return [
            'title' => fake()->sentence(4),
            'process' => fake()->numerify('#######-##.####.#.##.####'),
            'property_type' => fake()->randomElement(PropertyType::cases()),
            'auction_type' => fake()->randomElement(AuctionType::cases()),
            'payment_method' => fake()->optional()->randomElement(PaymentMethod::cases()),
            'occupation_status' => fake()->randomElement(OccupationStatus::cases()),
            'property_registration_number' => fake()->numerify('######'),
            'description' => fake()->paragraphs(2, true),
            'observations' => fake()->optional()->paragraph(),
            'total_footage' => fake()->numberBetween(50, 500),
            'utility_footage' => fake()->numberBetween(40, 400),
            'land_area' => fake()->numberBetween(100, 1000),
            'construction_area' => fake()->numberBetween(50, 400),
            'bedrooms' => fake()->numberBetween(1, 5),
            'bathrooms' => fake()->numberBetween(1, 4),
            'parking_spaces' => fake()->numberBetween(0, 3),
            'year_built' => fake()->numberBetween(1970, 2024),
            'appraisal_value' => fake()->numberBetween(100000, 2000000),
            'minimum_bid' => fake()->numberBetween(50000, 1500000),
            'start_auction_date' => $startDate,
            'end_auction_date' => $endDate,
            'visitation' => fake()->boolean(30),
            'address_id' => Address::factory(),
            'seller_id' => Seller::factory(),
            'source_url' => fake()->optional()->url(),
            'source_website' => fake()->optional()->domainName(),
        ];
    }

    public function house(): static
    {
        return $this->state(fn (array $attributes) => [
            'property_type' => PropertyType::House,
        ]);
    }

    public function apartment(): static
    {
        return $this->state(fn (array $attributes) => [
            'property_type' => PropertyType::Apartment,
        ]);
    }

    public function judicial(): static
    {
        return $this->state(fn (array $attributes) => [
            'auction_type' => AuctionType::Judicial,
        ]);
    }
}
