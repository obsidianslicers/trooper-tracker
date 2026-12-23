<?php

declare(strict_types=1);

namespace App\Messages\Events\Queries;

use App\Models\Event;
use Hyperdrive\Message;

/**
 * The map pin of the latest other event at the same venue address (case and outer spaces
 * ignored), so an address the garrison has trooped at before isn't geocoded again. A pin someone
 * moved by hand is reused too.
 *
 * @method static array{0: float, 1: float}|null call(string $address, ?int $except_event_id = null)
 */
final class GetAddressPosition extends Message
{
    public function __construct(
        private readonly string $address,
        private readonly ?int $except_event_id = null,
    ) {}

    /**
     * @return array{0: float, 1: float}|null
     */
    public function handle(): ?array
    {
        $address = mb_strtolower(trim($this->address));

        if ($address === '')
        {
            return null;
        }

        $event = Event::withTrashed()
            ->whereRaw('LOWER(TRIM('.Event::VENUE_ADDRESS.')) = ?', [$address])
            ->whereNotNull(Event::LATITUDE)
            ->whereNotNull(Event::LONGITUDE)
            ->when($this->except_event_id, fn ($query, int $id) => $query->whereKeyNot($id))
            ->latest(Event::ID)
            ->first([Event::LATITUDE, Event::LONGITUDE]);

        return $event ? [$event->latitude, $event->longitude] : null;
    }
}
