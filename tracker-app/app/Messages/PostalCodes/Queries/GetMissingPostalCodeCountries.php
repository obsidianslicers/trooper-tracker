<?php

declare(strict_types=1);

namespace App\Messages\PostalCodes\Queries;

use App\Models\PostalCode;
use Hyperdrive\Message;

/**
 * The garrison's postal code countries (TRACKER_POSTAL_CODE_COUNTRIES) that have no codes yet.
 *
 * @method static list<string> call()
 */
final class GetMissingPostalCodeCountries extends Message
{
    /**
     * @return list<string>
     */
    public function handle(): array
    {
        $imported = PostalCode::query()
            ->distinct()
            ->pluck(PostalCode::COUNTRY_CODE)
            ->all();

        return array_values(array_diff(config('tracker.postal_code_countries'), $imported));
    }
}
