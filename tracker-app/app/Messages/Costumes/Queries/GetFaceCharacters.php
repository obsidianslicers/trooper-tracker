<?php

declare(strict_types=1);

namespace App\Messages\Costumes\Queries;

use App\Models\Costume;
use Hyperdrive\Message;

/**
 * Every face character a costume is tagged with, once each, in alphabetical order: what an admin
 * picks from, so a typo doesn't split one character in two.
 *
 * @method static list<string> call()
 */
final class GetFaceCharacters extends Message
{
    /**
     * @return list<string>
     */
    public function handle(): array
    {
        return Costume::query()
            ->whereNotNull(Costume::FACE_CHARACTER)
            ->distinct()
            ->orderBy(Costume::FACE_CHARACTER)
            ->pluck(Costume::FACE_CHARACTER)
            ->values()
            ->all();
    }
}
