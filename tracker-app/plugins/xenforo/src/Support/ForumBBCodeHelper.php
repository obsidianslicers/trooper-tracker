<?php

namespace TroopTracker\Plugins\Xenforo\Support;

use App\Enums\Emoji;
use App\Enums\EventGuestStatus;
use App\Enums\EventTrooperStatus;
use App\Models\Event;
use App\Models\EventGuest;
use App\Models\EventShift;
use App\Models\EventTrooper;
use App\Models\Trooper;
use Illuminate\Support\Collection;

class ForumBBCodeHelper
{
    /**
     * One of the tracker's drawn emoji, as an image so every forum reader sees the same picture.
     */
    public static function emoji(Emoji $emoji, int $size = 20): string
    {
        return '[img width="'.$size.'px"]'.$emoji->imageUrl().'[/img]';
    }

    /**
     * The first post of a thread posted with the forum's live event box (add-on 1.3.0): the box,
     * then only the event's name, address and a link to it on the tracker. The box shows
     * everything else live; this text is what forum search, alert emails, quotes and readers
     * see when the tracker can't be reached, so it changes only when one of these does.
     */
    public static function fallbackTemplate(Event $event): string
    {
        $bb = "[TROOPTRACKER={$event->id}][/TROOPTRACKER]\n\n"
            .'[b]'.MarkdownToBBCode::escape($event->name).'[/b]';

        $location = implode(', ', array_filter([$event->venue, $event->venue_address]));

        if ($location !== '')
        {
            $bb .= "\n".MarkdownToBBCode::escape($location);
        }

        //  no emoji images: they come from the tracker, and this text is what shows when it's down
        return $bb."\n".'[url="'.route('events.display', $event).'"]View this troop on Troop Tracker[/url]';
    }

    /**
     * Generate BBCode for a forum thread for an event.
     */
    public static function threadTemplate(Event $event, string $roster = '', string $guests = ''): string
    {
        $bb = '[size=6][b]'.MarkdownToBBCode::escape($event->name).'[/b][/size]';

        if ($event->venue)
        {
            $bb .= "\n[size=4][i]".MarkdownToBBCode::escape($event->venue).'[/i][/size]';
        }

        //  not through e(): XenForo shows the entity, so "don't" would read "don&#039;t"
        //  (the type name comes from an administrator, not the request)
        if ($notice = $event->troopCreditNotice())
        {
            $bb .= "\n\n[b]".self::emoji(Emoji::INFO).' '.$notice.'[/b]';
        }

        $bb .= "\n\n[hr][/hr]\n";

        if ($event->venue_address)
        {
            $bb .= "\n[b]".self::emoji(Emoji::PIN).' Location:[/b] '
                .MarkdownToBBCode::escape($event->venue_address);
        }
        $bb .= "\n[b]".self::emoji(Emoji::CALENDAR).' Schedule:[/b] '.self::schedule($event);

        if ($event->event_website)
        {
            $bb .= "\n[b]".self::emoji(Emoji::LINK).' Website:[/b] '
                .self::website($event->event_website);
        }

        $bb .= self::detailsTable($event);

        if ($event->requested_character_types)
        {
            $bb .= "\n[b]Character Types:[/b] ".MarkdownToBBCode::escape($event->requested_character_types);
        }
        $bb .= "\n[b]Secure Changing Area:[/b] ".($event->secure_staging_area ? 'Yes' : 'No');

        //  amenities and comments are Markdown, as the event page renders them
        $amenities = MarkdownToBBCode::convert($event->amenities);

        if ($amenities !== '')
        {
            $bb .= "\n[b]Changing Area & Amenities:[/b]";
            $bb .= "\n[quote]".$amenities.'[/quote]';
        }

        $bb .= "\n[hr][/hr]";
        $bb .= "\n[size=5][b]".self::emoji(Emoji::MEGAPHONE, 28).' Organizer Comments[/b][/size]';
        $comments = MarkdownToBBCode::convert($event->comments) ?: 'No additional comments provided.';
        $referred_by = $event->referred_by ? MarkdownToBBCode::escape($event->referred_by) : 'N/A';
        $bb .= "\n\n[indent][size=4]".$comments.'[/size][/indent]';
        $bb .= "\n\n[color=#777777][i]Referred by: ".$referred_by.'[/i][/color]';

        if ($roster)
        {
            $bb .= "\n\n[hr][/hr]";
            $bb .= "\n[size=5][b]".self::emoji(Emoji::GROUP, 28).' Event Roster[/b][/size]';
            $bb .= "\n".$roster;
        }

        //  a section of its own, so the roster's rows still count the troopers
        if ($guests)
        {
            $bb .= "\n\n[hr][/hr]";
            $bb .= "\n[size=5][b]".self::emoji(Emoji::TICKET, 28).' Guests[/b][/size]';
            $bb .= "\n".$guests;
        }

        // Add sign-up link
        $bb .= "\n\n[hr][/hr]";
        $bb .= "\n[center][size=6][url=\"".url('/events/details/'.$event->id).'"]'
            .self::emoji(Emoji::BOLT_RIGHT, 32).' CLICK HERE TO SIGN UP '
            .self::emoji(Emoji::BOLT_LEFT, 32)
            .'[/url][/size][/center]';

        return $bb;
    }

    /**
     * Generate a detailed, auto-updated roster for an event.
     *
     *  - Single-shift events: one table of signups in signup order.
     *  - Multi-shift events: one table per shift, each headed by the shift's
     *    time display, shifts in start-time order.
     *  - Fallback when there are no signups.
     */
    public static function rosterSummary(Event $event): string
    {
        $event->loadMissing('event_shifts.event_troopers.trooper', 'event_shifts.event_troopers.costume');

        $shifts = $event->event_shifts->sortBy(EventShift::SHIFT_STARTS_AT)->values();

        if ($shifts->every(fn (EventShift $shift) => $shift->event_troopers->isEmpty()))
        {
            return '[center]No troopers are signed up for this event.[/center]';
        }

        if ($shifts->count() === 1)
        {
            return self::rosterTable($shifts->first()->event_troopers, $event->requiresCostume());
        }

        $sections = [];

        foreach ($shifts as $shift)
        {
            $section = '[b][u]'.$shift->time_display."[/u][/b]\n";

            $section .= $shift->event_troopers->isEmpty()
                ? '[center]No troopers are signed up for this shift.[/center]'
                : self::rosterTable($shift->event_troopers, $event->requiresCostume());

            $sections[] = $section;
        }

        return implode("\n", $sections);
    }

    /**
     * The guests troopers have brought, in sign-up order, or an empty string when there are none.
     * Multi-shift events get one table per shift that has guests, headed like the roster's.
     */
    public static function guestSummary(Event $event): string
    {
        $event->loadMissing('event_shifts.event_guests.added_by_trooper');

        $shifts = $event->event_shifts
            ->sortBy(EventShift::SHIFT_STARTS_AT)
            ->filter(fn (EventShift $shift) => $shift->event_guests->isNotEmpty())
            ->values();

        if ($shifts->isEmpty())
        {
            return '';
        }

        if ($event->event_shifts->count() === 1)
        {
            return self::guestTable($shifts->first()->event_guests);
        }

        return $shifts
            ->map(fn (EventShift $shift) => '[b][u]'.$shift->time_display."[/u][/b]\n"
                .self::guestTable($shift->event_guests))
            ->implode("\n");
    }

    /**
     * The event's start and end. The end repeats the date only when it falls on another day.
     */
    private static function schedule(Event $event): string
    {
        $end_format = $event->event_start->isSameDay($event->event_end) ? 'h:i A' : 'D m/d/y h:i A';

        return $event->event_start->format('D m/d/y h:i A')
            .' – '.$event->event_end->format($end_format);
    }

    /**
     * Link to the event's website. The field is free text, so anything that
     * isn't a plain http(s) URL is shown as text instead of a broken link.
     */
    private static function website(string $website): string
    {
        if (preg_match('#^https?://[^\s"\[\]<>]+$#i', $website))
        {
            return '[url="'.$website.'"]Click here to view[/url]';
        }

        return MarkdownToBBCode::escape($website);
    }

    /**
     * The event's short details as a three-column table, leaving out unset values.
     */
    private static function detailsTable(Event $event): string
    {
        $details = array_filter([
            'Attendees' => $event->expected_attendees,
            'Requested' => $event->requested_number_characters,
        ]) + [
            'Parking' => $event->parking_available ? 'Yes' : 'No',
            'Blasters' => $event->allow_blasters ? 'Yes' : 'No',
            'Props/Sabers' => $event->allow_props ? 'Yes' : 'No',
            'Accessible' => $event->accessible ? 'Yes' : 'No',
        ];

        $bb = "\n\n[table]";

        foreach (array_chunk($details, 3, true) as $row)
        {
            $bb .= "\n[tr]";

            foreach ($row as $label => $value)
            {
                $bb .= '[td][b]'.$label.':[/b] '.$value.'[/td]';
            }

            $bb .= str_repeat('[td][/td]', 3 - count($row)).'[/tr]';
        }

        return $bb."\n[/table]";
    }

    /**
     * Render a table with one row per signup, ordered by signup time. Events of a type troopers
     * don't wear a costume to leave out the Costume column.
     */
    private static function rosterTable(Collection $event_troopers, bool $with_costumes = true): string
    {
        $event_troopers = $event_troopers
            ->sortBy(fn (EventTrooper $event_trooper) => $event_trooper->signed_up_at)
            ->values();

        $bb = '[table][tr][td][b]Trooper Name[/b][/td]'
            .($with_costumes ? '[td][b]Costume[/b][/td]' : '')
            .'[td][b]Status[/b][/td][/tr]';

        foreach ($event_troopers as $event_trooper)
        {
            $status = $event_trooper->status instanceof EventTrooperStatus
                ? $event_trooper->status
                : EventTrooperStatus::from((string) $event_trooper->status);

            $status_label = to_title($status->name)->toString();

            $name = self::trooperName($event_trooper->trooper);
            $costume_label = self::costumeLabel($event_trooper);

            $bb .= "\n[tr][td]".MarkdownToBBCode::escape($name).'[/td]'
                .($with_costumes ? '[td]'.MarkdownToBBCode::escape($costume_label).'[/td]' : '')
                .'[td][i]'.$status_label.'[/i][/td][/tr]';
        }

        return $bb."\n[/table]";
    }

    /**
     * What a trooper on the roster wears: their costume, "Handler", or "No Costume Selected".
     */
    public static function costumeLabel(EventTrooper $event_trooper): string
    {
        if ($event_trooper->is_handler)
        {
            return 'Handler';
        }

        return $event_trooper->costume?->name ?? 'No Costume Selected';
    }

    /**
     * Render a table with one row per guest, ordered by sign-up time.
     */
    private static function guestTable(Collection $event_guests): string
    {
        $event_guests = $event_guests
            ->sortBy(fn (EventGuest $event_guest) => $event_guest->signed_up_at)
            ->values();

        $bb = '[table][tr][td][b]Guest Name[/b][/td][td][b]Guest Of[/b][/td][td][b]Status[/b][/td][/tr]';

        foreach ($event_guests as $event_guest)
        {
            $status = $event_guest->status instanceof EventGuestStatus
                ? $event_guest->status
                : EventGuestStatus::from((string) $event_guest->status);

            $host = self::trooperName($event_guest->added_by_trooper);

            $bb .= "\n[tr][td]".MarkdownToBBCode::escape($event_guest->name).'[/td]'
                .'[td]'.MarkdownToBBCode::escape($host).'[/td]'
                .'[td][i]'.to_title($status->name)->toString().'[/i][/td][/tr]';
        }

        return $bb."\n[/table]";
    }

    /**
     * A trooper's real name with their username after it, as "Jane Doe (TK-421)", so members
     * who know each other by either can find them. The username stands alone when the two match.
     */
    public static function trooperName(?Trooper $trooper): string
    {
        if ($trooper === null)
        {
            return 'Unknown Trooper';
        }

        $legal_name = trim((string) $trooper->legal_name);

        if ($legal_name === '' || $legal_name === $trooper->display_name)
        {
            return $trooper->display_name;
        }

        return $legal_name.' ('.$trooper->display_name.')';
    }
}
