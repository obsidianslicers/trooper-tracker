<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Services;

use App\Models\Event;
use TroopTracker\Plugins\Xenforo\Support\AddonVersionCheck;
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
        $roster = $this->buildRosterSummary($event);

        $message = ForumBBCodeHelper::threadTemplate($event, $roster, ForumBBCodeHelper::guestSummary($event));

        return $this->forumShowsEventBox()
            ? "[TROOPTRACKER={$event->id}][/TROOPTRACKER]\n\n".$message
            : $message;
    }

    /**
     * The live event box is the add-on's [TROOPTRACKER] BB code, new in add-on 1.3.0: an older
     * forum would show the tag as text.
     */
    private function forumShowsEventBox(): bool
    {
        $version = ($this->xenforo ?? app(XenforoService::class))->get_cached_addon_version();

        return $version !== null && version_compare($version, AddonVersionCheck::MINIMUM, '>=');
    }
}
