<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Address>
 */
class AddressFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'street' => fake()->streetName(),
            'number' => fake()->buildingNumber(),
            'complement' => fake()->optional(0.3)->secondaryAddress(),
            'neighborhood' => fake()->citySuffix().' '.fake()->lastName(),
            'city' => fake()->city(),
            'state' => fake()->stateAbbr(),
            'zip_code' => fake()->numerify('#####-###'),
            'country' => 'Brasil',
            'raw_address' => null,
            'formatted_address' => null,
            'latitude' => fake()->latitude(-33.75, 5.27),
            'longitude' => fake()->longitude(-73.99, -34.79),
            'google_place_id' => null,
            'is_validated' => false,
        ];
    }

    public function validated(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_validated' => true,
            'google_place_id' => 'ChIJ'.fake()->regexify('[A-Za-z0-9]{27}'),
            'formatted_address' => $attributes['street'].', '.$attributes['number'].' - '.$attributes['neighborhood'].', '.$attributes['city'].' - '.$attributes['state'].', '.$attributes['zip_code'].', Brasil',
        ]);
    }
}
