<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Base\PostalCode as BasePostalCode;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PostalCode extends BasePostalCode
{
    use HasFactory;

    /**
     * The form postal codes are stored and looked up in: capitals, single spaces.
     */
    public static function normalize(string $postal_code): string
    {
        return strtoupper(trim((string) preg_replace('/\s+/', ' ', $postal_code)));
    }
}
