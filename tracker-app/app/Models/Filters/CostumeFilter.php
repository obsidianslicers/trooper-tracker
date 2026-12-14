<?php

declare(strict_types=1);

namespace App\Models\Filters;

use App\Models\Costume;
use Illuminate\Database\Eloquent\Builder;

class CostumeFilter extends QueryFilter
{
    /** The face_character value that keeps every costume tagged with any character. */
    public const ANY_FACE_CHARACTER = '*';

    protected function filters(): array
    {
        return [
            'search_term' => 'searchTerm',
            'face_character' => 'faceCharacter',
        ];
    }

    protected function faceCharacter(Builder $query, $value): Builder
    {
        if (! is_string($value))
        {
            return $query;
        }

        if ($value === self::ANY_FACE_CHARACTER)
        {
            return $query->whereNotNull(Costume::FACE_CHARACTER);
        }

        return $query->where(Costume::FACE_CHARACTER, $value);
    }

    protected function searchTerm(Builder $query, $value): Builder
    {
        if (strlen($value) >= 3)
        {
            return $query->searchFor($value);
        }

        return $query;
    }
}
