<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Assistant\Messages\Queries;

use App\Messages\Troopers\Queries\Costumes\GetTrooperCostumes;
use App\Models\Costume;
use App\Models\OrganizationCostume;
use App\Models\Trooper;
use App\Models\TrooperCostume;
use Hyperdrive\Contracts\Actor;
use Hyperdrive\Message;

/**
 * The asking member's costumes, for Ask's get_my_costumes tool, as the Costumes tab of their
 * account lists them: each costume with the clubs that approved it and the clubs still to
 * approve it. Clubs that merely offer the costume aren't listed.
 *
 * @method static list<array{costume: string, approved_by: list<string>, waiting_for_approval_by: list<string>}> call(Actor $actor)
 */
final class GetMemberCostumes extends Message
{
    /**
     * @param  Actor&Trooper  $actor
     */
    public function __construct(private readonly Actor $actor) {}

    /**
     * @return list<array{costume: string, approved_by: list<string>, waiting_for_approval_by: list<string>}>
     */
    public function handle(): array
    {
        return GetTrooperCostumes::call($this->actor)
            ->map(fn (Costume $costume): array => [
                'costume' => $costume->name,
                'approved_by' => $this->clubs($costume, pending: false),
                'waiting_for_approval_by' => $this->clubs($costume, pending: true),
            ])
            ->values()
            ->all();
    }

    /**
     * The clubs where the member has this costume, approved or still waiting for approval.
     *
     * @return list<string>
     */
    private function clubs(Costume $costume, bool $pending): array
    {
        return $costume->organization_costumes
            ->filter(fn (OrganizationCostume $oc): bool => $oc->trooper_costumes
                ->contains(fn (TrooperCostume $tc): bool => $tc->isPending() === $pending))
            ->map(fn (OrganizationCostume $oc): ?string => $oc->organization?->name)
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();
    }
}
