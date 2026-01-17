<?php

namespace Database\Factories;

use App\Enums\SellerType;
use App\Models\Address;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Seller>
 */
class SellerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'type' => fake()->randomElement(SellerType::cases()),
            'registration_number' => fake()->numerify('##.###.###/####-##'),
            'address_id' => null,
            'photo' => null,
        ];
    }

    public function withAddress(): static
    {
        return $this->state(fn (array $attributes) => [
            'address_id' => Address::factory(),
        ]);
    }

    public function bank(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => SellerType::Bank,
            'name' => fake()->randomElement(['Banco do Brasil', 'Caixa Econômica Federal', 'Itaú', 'Bradesco', 'Santander']),
        ]);
    }

    public function government(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => SellerType::Government,
        ]);
    }

    public function judicialAuthority(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => SellerType::JudicialAuthority,
        ]);
    }
}
