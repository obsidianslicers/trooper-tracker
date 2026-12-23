<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\PostalCode;
use Database\Factories\Base\PostalCodeFactory as BasePostalCodeFactory;

class PostalCodeFactory extends BasePostalCodeFactory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return parent::definition();
    }

    public function at(string $country_code, string $postal_code, float $latitude, float $longitude): static
    {
        return $this->state(fn (array $attributes): array => [
            PostalCode::COUNTRY_CODE => $country_code,
            PostalCode::POSTAL_CODE => $postal_code,
            PostalCode::LATITUDE => $latitude,
            PostalCode::LONGITUDE => $longitude,
        ]);
    }
}
