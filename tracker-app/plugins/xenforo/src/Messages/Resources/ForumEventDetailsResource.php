<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Messages\Resources;

use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use TroopTracker\Plugins\Xenforo\Support\MarkdownToBBCode;

/**
 * What the event box in a forum thread shows under the shifts: the details the thread's post
 * used to carry, so an edit on the tracker shows without rewriting the post. Amenities and
 * comments are Markdown on the tracker and go as BB code, which the forum renders safely.
 *
 * @mixin Event
 */
final class ForumEventDetailsResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            Event::VENUE_ADDRESS => $this->venue_address,
            Event::EVENT_WEBSITE => $this->event_website,
            Event::EXPECTED_ATTENDEES => $this->expected_attendees ?: null,
            Event::REQUESTED_NUMBER_CHARACTERS => $this->requested_number_characters ?: null,
            Event::REQUESTED_CHARACTER_TYPES => $this->requested_character_types,
            Event::SECURE_STAGING_AREA => (bool) $this->secure_staging_area,
            Event::PARKING_AVAILABLE => (bool) $this->parking_available,
            Event::ALLOW_BLASTERS => (bool) $this->allow_blasters,
            Event::ALLOW_PROPS => (bool) $this->allow_props,
            Event::ACCESSIBLE => (bool) $this->accessible,
            Event::AMENITIES => MarkdownToBBCode::convert($this->amenities),
            Event::COMMENTS => MarkdownToBBCode::convert($this->comments),
            Event::REFERRED_BY => $this->referred_by,
            'credit_notice' => $this->troopCreditNotice(),
        ];
    }
}
