<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Assistant\Messages\Queries;

use App\Models\Organization;
use App\Models\Trooper;
use App\Models\TrooperAssignment;
use Hyperdrive\Contracts\Actor;
use Hyperdrive\Message;
use Illuminate\Support\Collection;

/**
 * What Ask may know about the member asking, so it can answer for them: their role, the clubs
 * they belong to and moderate, and when a visitor's access ends. Nothing that identifies them
 * (no name, email or troops): an organization or role is shared by many members.
 *
 * @method static array call(Actor $actor)
 */
final class GetMemberContext extends Message
{
    /**
     * @param  Actor&Trooper  $actor
     */
    public function __construct(private readonly Actor $actor) {}

    /**
     * @return array{role: string, clubs: list<string>, moderates: list<string>, visitor_until: ?string}
     */
    public function handle(): array
    {
        $assignments = $this->actor->trooper_assignments()->with('organization')->get();

        return [
            'role' => $this->actor->membership_role->value,
            'clubs' => $this->paths($assignments, TrooperAssignment::IS_MEMBER),
            'moderates' => $this->actor->is_moderator
                ? $this->paths($assignments, TrooperAssignment::IS_MODERATOR)
                : [],
            'visitor_until' => $this->actor->is_visitor
                ? $this->actor->visitor_expires_at?->format('F j, Y')
                : null,
        ];
    }

    /**
     * The organizations of the assignments with $flag set, each with the clubs above it
     * ("501st Legion › Midwest Garrison").
     *
     * @param  Collection<int, TrooperAssignment>  $assignments
     * @return list<string>
     */
    private function paths(Collection $assignments, string $flag): array
    {
        $organizations = $assignments->where($flag, true)
            ->pluck('organization')
            ->filter()
            ->unique(Organization::ID)
            ->values();
        $paths = array_values(Organization::buildPathLabels($organizations));

        sort($paths);

        return $paths;
    }
}
