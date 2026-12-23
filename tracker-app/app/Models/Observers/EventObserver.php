<?php

declare(strict_types=1);

namespace App\Models\Observers;

use App\Events\EventDetailsChanged;
use App\Jobs\SendEventUpdatedNotificationsJob;
use App\Messages\Events\Commands\GeocodeEvent;
use App\Models\Event;
use App\Models\EventType;
use App\Models\Organization;
use Throwable;

/**
 * Handles lifecycle events for the Event model.
 *
 * Observes Event model changes and performs related actions such as geocoding,
 * update notifications.
 */
class EventObserver
{
    /**
     * Handle the Event "creating" event.
     *
     * Sets the primary_organization_id based on the event's organization's primary club,
     * and the default event type when none was picked.
     *
     * @param  Event  $event  The event instance being created.
     */
    public function creating(Event $event): void
    {
        $this->syncPrimaryOrganization($event);

        $event->event_type_id ??= EventType::defaultId();
    }

    /**
     * Handle the Event "updating" event.
     *
     * Re-derives primary_organization_id when the hosting organization changes, and drops the
     * geocoding failure once the event has a pin.
     *
     * @param  Event  $event  The event instance being updated.
     */
    public function updating(Event $event): void
    {
        if ($event->isDirty(Event::ORGANIZATION_ID))
        {
            $this->syncPrimaryOrganization($event);
        }

        //  a pin placed by hand settles an address the tracker couldn't find
        if ($event->latitude !== null && $event->longitude !== null)
        {
            $event->geocode_failed_at = null;
        }
    }

    /**
     * Handle the Event "created" event.
     *
     * @param  Event  $event  The event instance that was created.
     */
    public function created(Event $event): void
    {
        //  a copied event keeps its pin, which someone may have moved by hand
        if ($event->latitude === null || $event->longitude === null)
        {
            $this->storeGeocode($event);
        }
    }

    /**
     * Handle the Event "updated" event.
     *
     * Re-geocodes the event location when the address changed, unless the pin was moved by hand
     * in the same save. The changes are read first: saving the coordinates resets them.
     *
     * @param  Event  $event  The event instance that was updated.
     */
    public function updated(Event $event): void
    {
        $should_geocode = $event->wasChanged(Event::VENUE_ADDRESS)
            && !$event->wasChanged([Event::LATITUDE, Event::LONGITUDE]);

        $watch_fields = [
            Event::NAME,
            Event::EVENT_START,
            Event::EVENT_END,
            Event::VENUE,
            Event::VENUE_ADDRESS,
            Event::COMMENTS,
        ];
        $changed = array_values(array_intersect($watch_fields, array_keys($event->getChanges())));

        if ($should_geocode)
        {
            $this->storeGeocode($event);
        }

        if ($changed !== [])
        {
            dispatch(new SendEventUpdatedNotificationsJob($event, $changed));

            EventDetailsChanged::dispatch($event, $changed);
        }
    }

    /**
     * Derive primary_organization_id from the hosting organization's primary club.
     *
     * @param  Event  $event  The event instance being persisted.
     */
    private function syncPrimaryOrganization(Event $event): void
    {
        if ($event->organization_id === null)
        {
            return;
        }

        $organization = Organization::findOrFail($event->organization_id);

        $event->primary_organization_id = $organization->getPrimaryClub()->id;
    }

    /**
     * Place the event's map pin from its venue address.
     *
     * @param  Event  $event  The event instance to geocode.
     */
    private function storeGeocode(Event $event): void
    {
        if (config('app.env') === 'testing')
        {
            //  don't attempt geocoding during tests to avoid external API calls and potential rate limits
            return;
        }

        try
        {
            GeocodeEvent::call(event: $event);
        }
        catch (Throwable $e)
        {
            report($e);
        }
    }
}
