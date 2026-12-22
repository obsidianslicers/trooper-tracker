<?php

namespace Database\Factories\Base;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use App\Models\PostalCode;

class PostalCodeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            PostalCode::COUNTRY_CODE => $this->faker->countryCode(),
            PostalCode::POSTAL_CODE => $this->faker->postcode(),
            PostalCode::LATITUDE => $this->faker->latitude(),
            PostalCode::LONGITUDE => $this->faker->longitude(),
        ];
    }
}
