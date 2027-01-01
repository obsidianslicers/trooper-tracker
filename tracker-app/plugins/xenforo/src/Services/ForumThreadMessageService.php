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
     * Builds the thread's first post. With the live event box (decided when the thread was
     * posted, and otherwise by whether the forum shows the box now) the post is the short
     * fallback; an older thread keeps the full text with the roster.
     */
    public function buildThreadMessage(Event $event, ?bool $live_box = null): string
    {
        if ($live_box ?? ($this->xenforo ?? app(XenforoService::class))->forum_shows_live_event_box())
        {
            return ForumBBCodeHelper::fallbackTemplate($event);
        }

        $roster = $this->buildRosterSummary($event);

        return ForumBBCodeHelper::threadTemplate($event, $roster, ForumBBCodeHelper::guestSummary($event));
    }
}
