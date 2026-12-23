<?php

declare(strict_types=1);

namespace App\Messages\Events\PageData;

use App\Facades\TroopTrackerFacade as TroopTracker;
use App\Messages\Events\Queries\GetEventsForDisplay;
use App\Messages\Events\Queries\GetTrooperSignUpStatuses;
use App\Messages\Events\Resources\HomePositionResource;
use App\Messages\Events\Resources\UnreadNoticesResource;
use App\Messages\Events\Resources\UpcomingEventResource;
use App\Messages\Notices\Queries\GetFirstUnreadNotice;
use App\Messages\Notices\Queries\GetUnreadNoticeCount;
use App\Messages\Organizations\Queries\GetOrganizationsForPicker;
use App\Messages\Organizations\Resources\HostingOrganizationOptions;
use App\Messages\PostalCodes\Queries\GetPostalCodePosition;
use App\Messages\PostalCodes\Queries\HasPostalCodes;
use App\Messages\Support\Queries\GetSupportGoal;
use App\Messages\Support\Resources\SupportGoalResource;
use App\Models\Event;
use App\Models\EventShift;
use App\Models\Trooper;
use Closure;
use Hyperdrive\Contracts\Actor;
use Hyperdrive\Message;
use Illuminate\Support\Collection;

/**
 * Everything the upcoming events list shows: the events with their shifts and who is going,
 * the trooper's own sign-ups, the filter choices, any unread notice, and where home is for Near me.
 *
 * @method static array call(Actor $actor)
 */
final class ListEventsPageData extends Message
{
    /** @param  Actor&Trooper  $actor */
    public function __construct(private readonly Actor $actor) {}

    public function handle(): array
    {
        return [
            'events' => $this->getEvents(),
            'hosting_organizations' => new HostingOrganizationOptions(
                GetOrganizationsForPicker::call(trooper: $this->actor, data: []),
            ),
            'notices' => $this->getNotices(),
            'has_map' => (bool) config('services.google.maps_browser_key'),
            'show_allowed_orgs' => (bool) config('tracker.show_allowed_orgs'),
            'support' => $this->getSupport(),
            'home' => $this->getHome(),
            'can_set_home' => $this->canSetHome(),
        ];
    }

    private function canSetHome(): bool
    {
        $country = config('tracker.postal_code_country');

        return $country !== null && HasPostalCodes::call(country_code: $country);
    }

    /**
     * Near me's starting point when the trooper saved a home postal code.
     */
    private function getHome(): ?HomePositionResource
    {
        $country = config('tracker.postal_code_country');
        $code = $this->actor->home_postal_code;

        if ($country === null || $code === null)
        {
            return null;
        }

        $position = GetPostalCodePosition::call(country_code: $country, postal_code: $code);

        return $position ? new HomePositionResource($position, $code) : null;
    }

    /**
     * The support goal is slow to work out, so it comes as a closure the page can load later.
     */
    private function getSupport(): ?Closure
    {
        return TroopTracker::isSupportGoalEnabled()
            ? fn (): SupportGoalResource => new SupportGoalResource(GetSupportGoal::call())
            : null;
    }

    /**
     * @return Collection<int, UpcomingEventResource>
     */
    private function getEvents(): Collection
    {
        $events = GetEventsForDisplay::call();

        $my_statuses = GetTrooperSignUpStatuses::call(
            trooper: $this->actor,
            event_shift_ids: $events
                ->flatMap(fn (Event $event) => $event->event_shifts->pluck(EventShift::ID))
                ->all(),
        );

        return $events
            ->map(fn (Event $event) => new UpcomingEventResource($event, $my_statuses))
            ->values();
    }

    private function getNotices(): UnreadNoticesResource
    {
        $count = GetUnreadNoticeCount::call(trooper: $this->actor);

        return new UnreadNoticesResource(
            $count,
            $count === 1 ? GetFirstUnreadNotice::call(trooper: $this->actor) : null,
        );
    }
}
