<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Services;

use App\Models\Event;
use TroopTracker\Plugins\Xenforo\Support\ForumBBCodeHelper;

/**
 * Builds forum thread message content for event posts.
 */
class ForumThreadMessageService
{
    public function __construct(private readonly ?XenforoService $xenforo = null) {}

    /**
     * Generates a formatted roster summary for the given event.
     */
    public function buildRosterSummary(Event $event): string
    {
        return ForumBBCodeHelper::rosterSummary($event);
    }

    /**
     * Builds the full forum thread message for the given event.
     */
    public function buildThreadMessage(Event $event): string
    {
        //  the live event box (add-on 1.3.0) shows spots and the roster as they change, so the post
        //  keeps only what rarely does; an older forum would show the tag as text
        if (($this->xenforo ?? app(XenforoService::class))->forum_shows_live_event_box())
        {
            return "[TROOPTRACKER={$event->id}][/TROOPTRACKER]\n\n".ForumBBCodeHelper::threadTemplate($event, under_live_box: true);
        }

        $roster = $this->buildRosterSummary($event);

        return ForumBBCodeHelper::threadTemplate($event, $roster, ForumBBCodeHelper::guestSummary($event));
    }
}
