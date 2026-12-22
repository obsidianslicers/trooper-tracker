<?php

declare(strict_types=1);

namespace App\Messages\PostalCodes\Queries;

use App\Models\PostalCode;
use Hyperdrive\Message;

/**
 * Whether a country's postal codes are imported yet.
 *
 * @method static bool call(string $country_code)
 */
final class HasPostalCodes extends Message
{
    public function __construct(private readonly string $country_code) {}

    public function handle(): bool
    {
        return PostalCode::where(PostalCode::COUNTRY_CODE, strtoupper($this->country_code))->exists();
    }
}
