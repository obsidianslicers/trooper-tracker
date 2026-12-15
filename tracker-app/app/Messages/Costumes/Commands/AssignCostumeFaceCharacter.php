<?php

declare(strict_types=1);

namespace App\Messages\Costumes\Commands;

use App\Models\Costume;
use Hyperdrive\Concerns\ShouldBeTransactional;
use Hyperdrive\Message;

/**
 * Tags several costumes as one face character at once (every Darth Vader variant, say), or clears
 * the tag when $face_character is null. Returns how many costumes it changed.
 *
 * @method static int call(array $costume_ids, ?string $face_character)
 */
final class AssignCostumeFaceCharacter extends Message
{
    use ShouldBeTransactional;

    /** @param  array<int, int>  $costume_ids */
    public function __construct(
        private readonly array $costume_ids,
        private readonly ?string $face_character,
    ) {}

    public function handle(): int
    {
        $costumes = Costume::query()->whereKey($this->costume_ids)->get();

        foreach ($costumes as $costume)
        {
            $costume->face_character = $this->face_character;
            $costume->save();
        }

        return $costumes->count();
    }
}
