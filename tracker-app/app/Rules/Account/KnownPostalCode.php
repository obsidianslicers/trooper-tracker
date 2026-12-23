<?php

declare(strict_types=1);

namespace App\Rules\Account;

use App\Messages\PostalCodes\Queries\GetPostalCodePosition;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * A home postal code Near me can place: one in the imported list for the garrison's country.
 */
class KnownPostalCode implements ValidationRule
{
    public function __construct(private readonly ?string $country_code) {}

    /**
     * @param  Closure(string): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!is_string($value) || $this->country_code === null)
        {
            return;
        }

        if (GetPostalCodePosition::call(country_code: $this->country_code, postal_code: $value) === null)
        {
            $fail(__('account.We couldn\'t find that postal code. Check it, or leave it blank.'));
        }
    }
}
