<?php

declare(strict_types=1);

namespace App\Messages\PostalCodes\Queries;

use App\Models\PostalCode;
use Hyperdrive\Message;

/**
 * Where a postal code is. Some countries' lists hold only the first part of a code (the UK's
 * "SW1A" of "SW1A 1AA", Canada's "M5V" of "M5V 3L9"), so a full code falls back to that part,
 * as does a US ZIP+4 ("60601-1234") to its ZIP.
 *
 * @method static PostalCode|null call(string $country_code, string $postal_code)
 */
final class GetPostalCodePosition extends Message
{
    public function __construct(
        private readonly string $country_code,
        private readonly string $postal_code,
    ) {}

    public function handle(): ?PostalCode
    {
        $candidates = $this->candidates(PostalCode::normalize($this->postal_code));

        if ($candidates === [])
        {
            return null;
        }

        return PostalCode::where(PostalCode::COUNTRY_CODE, strtoupper($this->country_code))
            ->whereIn(PostalCode::POSTAL_CODE, $candidates)
            ->get()
            ->sortBy(fn (PostalCode $row) => array_search($row->postal_code, $candidates, true))
            ->first();
    }

    /**
     * @return list<string> The code, then its shorter forms, most precise first
     */
    private function candidates(string $code): array
    {
        if ($code === '')
        {
            return [];
        }

        $candidates = [$code];

        foreach ([' ', '-'] as $separator)
        {
            if (str_contains($code, $separator))
            {
                $candidates[] = strstr($code, $separator, true);
            }
        }

        //  UK and Canadian codes typed without their space: the second part is always 3 long.
        if (!str_contains($code, ' ') && !str_contains($code, '-') && strlen($code) > 4)
        {
            $candidates[] = substr($code, 0, -3);
        }

        return array_values(array_unique($candidates));
    }
}
