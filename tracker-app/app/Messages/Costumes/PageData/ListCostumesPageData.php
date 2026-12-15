<?php

declare(strict_types=1);

namespace App\Messages\Costumes\PageData;

use App\Messages\Costumes\Queries\GetFaceCharacters;
use App\Messages\Costumes\Resources\CostumeRowResource;
use App\Models\Costume;
use App\Models\Filters\CostumeFilter;
use App\Models\Organization;
use App\Models\OrganizationCostume;
use Hyperdrive\Message;

/**
 * The Command Staff costume list: one page of costumes with the clubs that offer each and the face
 * character each portrays, plus the characters already in use, to filter by and to tag ticked
 * costumes with. Showing every face character groups the costumes by character.
 *
 * @method static array call(CostumeFilter $filter, string|null $search_term = null, string|null $face_character = null)
 */
final class ListCostumesPageData extends Message
{
    public function __construct(
        private readonly CostumeFilter $filter,
        private readonly ?string $search_term = null,
        private readonly ?string $face_character = null,
    ) {}

    public function handle(): array
    {
        $organizations = fn ($q) => $q
            ->wherePivotNull(OrganizationCostume::DELETED_AT)
            ->orderBy(Organization::NAME);

        $costumes = Costume::with(['organizations' => $organizations])
            ->when(
                $this->face_character === CostumeFilter::ANY_FACE_CHARACTER,
                fn ($q) => $q->orderBy(Costume::FACE_CHARACTER),
            )
            ->orderBy(Costume::NAME)
            ->filterWith($this->filter)
            ->paginate(15)
            ->withQueryString();

        return [
            'costumes' => CostumeRowResource::collection($costumes),
            'search_term' => $this->search_term ?? '',
            'face_character' => $this->face_character ?? '',
            'face_characters' => GetFaceCharacters::call(),
        ];
    }
}
