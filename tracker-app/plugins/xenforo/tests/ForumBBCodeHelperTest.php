<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Tests;

use App\Enums\Emoji;
use App\Models\Event;
use App\Models\EventGuest;
use App\Models\EventShift;
use App\Models\EventTrooper;
use App\Models\EventType;
use App\Models\Trooper;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use TroopTracker\Plugins\Xenforo\Support\ForumBBCodeHelper;

class ForumBBCodeHelperTest extends TestCase
{
    use RefreshDatabase;
    use UsesXenforoPlugin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enableXenforo();
    }

    public function test_thread_template_includes_required_fields_and_sign_up_link(): void
    {
        $event = Event::factory()
            ->forForumBbcodeTemplate()
            ->create();

        $result = ForumBBCodeHelper::threadTemplate($event);

        $this->assertStringContainsString('[size=6][b]'.$event->name.'[/b][/size]', $result);
        $this->assertStringContainsString('[size=4][i]'.$event->venue.'[/i][/size]', $result);
        $this->assertStringContainsString('[b]'.ForumBBCodeHelper::emoji(Emoji::PIN).' Location:[/b] '.$event->venue_address, $result);
        $this->assertStringContainsString('[b]'.ForumBBCodeHelper::emoji(Emoji::CALENDAR).' Schedule:[/b] Tue 03/10/26 02:30 PM – 06:00 PM', $result);
        $this->assertStringContainsString(
            '[center][size=6][url="'.url('/events/details/'.$event->id).'"]'.ForumBBCodeHelper::emoji(Emoji::BOLT_RIGHT, 32).' CLICK HERE TO SIGN UP '.ForumBBCodeHelper::emoji(Emoji::BOLT_LEFT, 32).'[/url][/size][/center]',
            $result
        );
    }

    public function test_fallback_template_is_the_box_then_only_the_name_address_and_tracker_link(): void
    {
        $event = Event::factory()->forForumBbcodeTemplate()->create([
            Event::NAME => 'Tampa Bay Comic Con',
            Event::VENUE => 'Fairgrounds',
            Event::VENUE_ADDRESS => '4800 US-301, Tampa, FL',
            Event::COMMENTS => 'Bring water',
        ]);

        $result = ForumBBCodeHelper::fallbackTemplate($event);

        $this->assertStringStartsWith("[TROOPTRACKER={$event->id}][/TROOPTRACKER]\n\n[b]Tampa Bay Comic Con[/b]", $result);
        $this->assertStringContainsString('Fairgrounds, 4800 US-301, Tampa, FL', $result);
        $this->assertStringContainsString('[url="'.route('events.display', $event).'"]View this troop on Troop Tracker[/url]', $result);
        $this->assertStringNotContainsString('Bring water', $result);
        $this->assertStringNotContainsString('Website', $result);
    }

    public function test_thread_template_says_when_the_event_does_not_count(): void
    {
        $event_type = EventType::factory()->uncounted()->create([EventType::NAME => 'Armor Party']);
        $event = Event::factory()
            ->forForumBbcodeTemplate()
            ->state([Event::EVENT_TYPE_ID => $event_type->id])
            ->create();

        $result = ForumBBCodeHelper::threadTemplate($event);

        //  under the title and venue, above the details
        $this->assertStringContainsString(
            "[/i][/size]\n\n[b]".ForumBBCodeHelper::emoji(Emoji::INFO)." Non-troop-credit event: Does not count toward troop totals.[/b]\n\n[hr][/hr]",
            $result
        );
    }

    public function test_thread_template_says_when_same_day_shifts_count_as_one_troop(): void
    {
        config(['tracker.count_as_one_troop_per_day' => true]);
        $event = Event::factory()->forForumBbcodeTemplate()->create();
        $day = now()->addDays(10)->setTime(9, 0);

        foreach ([$day, $day->copy()->setTime(13, 0)] as $start)
        {
            EventShift::factory()->forEvent($event)->withShiftStartsAt($start)->withShiftEndsAt($start->copy()->addHours(3))->create();
        }

        $this->assertStringContainsString(
            "[/i][/size]\n\n[b]".ForumBBCodeHelper::emoji(Emoji::INFO)." One troop per day: more than one shift on the same day counts as one troop.[/b]\n\n[hr][/hr]",
            ForumBBCodeHelper::threadTemplate($event->fresh())
        );
    }

    public function test_thread_template_says_nothing_about_counting_for_a_counted_event(): void
    {
        $event = Event::factory()->forForumBbcodeTemplate()->create();

        $this->assertStringNotContainsString('troop totals', ForumBBCodeHelper::threadTemplate($event));
    }

    public function test_thread_template_shows_the_end_date_when_an_event_runs_past_one_day(): void
    {
        $event = Event::factory()
            ->forForumBbcodeTemplate()
            ->state([Event::EVENT_END => now()->setDate(2026, 3, 11)->setTime(1, 0, 0)])
            ->create();

        $result = ForumBBCodeHelper::threadTemplate($event);

        $this->assertStringContainsString('[b]'.ForumBBCodeHelper::emoji(Emoji::CALENDAR).' Schedule:[/b] Tue 03/10/26 02:30 PM – Wed 03/11/26 01:00 AM', $result);
    }

    public function test_thread_template_shows_text_fields_as_written(): void
    {
        $event = Event::factory()
            ->forForumBbcodeTemplate()
            ->withForumBbcodeEscapableText()
            ->create();

        $result = ForumBBCodeHelper::threadTemplate($event);

        //  XenForo escapes HTML itself, so only a "[" that could start a tag is escaped
        $this->assertStringContainsString(
            '[size=6][b][plain][[/plain]b]Imperial[plain][[/plain]/b] Muster & "Parade"[/b][/size]',
            $result
        );
        $this->assertStringContainsString('[size=4][i]Hall & Hangar[/i][/size]', $result);
        $this->assertStringContainsString('[b]'.ForumBBCodeHelper::emoji(Emoji::PIN).' Location:[/b] 1 "Docking Bay" Lane', $result);
        $this->assertStringContainsString(
            '[b]Character Types:[/b] Jedi < Sith & [plain][[/plain]Bounty Hunters]',
            $result
        );
        $this->assertStringContainsString("[quote]Children's Hall & [plain][[/plain]Hangar][/quote]", $result);
        $this->assertStringContainsString(
            '[indent][size=4]Bring armor & "props" [plain][[/plain]if you have them].[/size][/indent]',
            $result
        );
        $this->assertStringContainsString("Referred by: O'Brien & [plain][[/plain]Sons]", $result);
        $this->assertStringNotContainsString('&amp;', $result);
        $this->assertStringNotContainsString('&quot;', $result);
        $this->assertStringNotContainsString('&#039;', $result);
    }

    public function test_thread_template_turns_markdown_comments_and_amenities_into_bbcode(): void
    {
        $event = Event::factory()
            ->forForumBbcodeTemplate()
            ->state([
                Event::AMENITIES => 'Water **provided**',
                Event::COMMENTS => "Arrive **early**.\n\n| Time | What |\n|---|---|\n| 9:30 | Check in |",
            ])
            ->create();

        $result = ForumBBCodeHelper::threadTemplate($event);

        $this->assertStringContainsString('[quote]Water [b]provided[/b][/quote]', $result);
        $this->assertStringContainsString(
            "[indent][size=4]Arrive [b]early[/b].\n\n[table]\n"
            ."[tr][th]Time[/th][th]What[/th][/tr]\n"
            ."[tr][td]9:30[/td][td]Check in[/td][/tr]\n"
            .'[/table][/size][/indent]',
            $result
        );
        $this->assertStringNotContainsString('|', $result);
    }

    public function test_thread_template_says_no_comments_when_the_comments_are_only_markup(): void
    {
        $event = Event::factory()
            ->forForumBbcodeTemplate()
            ->state([Event::COMMENTS => '<!-- nothing here -->', Event::AMENITIES => '   '])
            ->create();

        $result = ForumBBCodeHelper::threadTemplate($event);

        $this->assertStringContainsString('[indent][size=4]No additional comments provided.[/size][/indent]', $result);
        $this->assertStringNotContainsString('Amenities:', $result);
    }

    public function test_thread_template_links_a_website_url_without_escaping_it(): void
    {
        $event = Event::factory()
            ->forForumBbcodeTemplate()
            ->state([Event::EVENT_WEBSITE => 'https://example.org/troop?faction=empire&rank=tk'])
            ->create();

        $result = ForumBBCodeHelper::threadTemplate($event);

        $this->assertStringContainsString(
            '[b]'.ForumBBCodeHelper::emoji(Emoji::LINK).' Website:[/b] [url="https://example.org/troop?faction=empire&rank=tk"]Click here to view[/url]',
            $result
        );
    }

    public function test_thread_template_shows_a_website_that_is_not_a_url_as_text(): void
    {
        $event = Event::factory()
            ->forForumBbcodeTemplate()
            ->state([Event::EVENT_WEBSITE => 'see the "flyer" [attached]'])
            ->create();

        $result = ForumBBCodeHelper::threadTemplate($event);

        $this->assertStringContainsString('[b]'.ForumBBCodeHelper::emoji(Emoji::LINK).' Website:[/b] see the "flyer" [plain][[/plain]attached]', $result);
        $this->assertStringNotContainsString('Click here to view', $result);
    }

    public function test_thread_template_omits_optional_sections_when_values_are_missing(): void
    {
        $event = Event::factory()
            ->forForumBbcodeTemplate()
            ->withForumBbcodeOptionalFieldsMissing()
            ->create();

        $result = ForumBBCodeHelper::threadTemplate($event);

        $this->assertStringNotContainsString('Website:', $result);
        $this->assertStringNotContainsString('Attendees:', $result);
        $this->assertStringNotContainsString('Requested:', $result);
        $this->assertStringNotContainsString('Character Types:', $result);
        $this->assertStringNotContainsString('Amenities:', $result);
        $this->assertStringContainsString('[indent][size=4]No additional comments provided.[/size][/indent]', $result);
        $this->assertStringContainsString('[color=#777777][i]Referred by: N/A[/i][/color]', $result);
    }

    public function test_thread_template_puts_details_in_a_three_column_table(): void
    {
        $event = Event::factory()
            ->forForumBbcodeTemplate()
            ->create();

        $result = ForumBBCodeHelper::threadTemplate($event);

        $this->assertStringContainsString(
            "[table]\n"
            .'[tr][td][b]Attendees:[/b] 250[/td][td][b]Requested:[/b] 12[/td][td][b]Parking:[/b] Yes[/td][/tr]'."\n"
            .'[tr][td][b]Blasters:[/b] No[/td][td][b]Props/Sabers:[/b] Yes[/td][td][b]Accessible:[/b] No[/td][/tr]'."\n"
            .'[/table]',
            $result
        );
        $this->assertStringContainsString('[b]Secure Changing Area:[/b] Yes', $result);
    }

    public function test_thread_template_pads_the_last_table_row_when_details_are_missing(): void
    {
        $event = Event::factory()
            ->forForumBbcodeTemplate()
            ->withForumBbcodeOptionalFieldsMissing()
            ->create();

        $result = ForumBBCodeHelper::threadTemplate($event);

        $this->assertStringContainsString(
            '[tr][td][b]Parking:[/b] Yes[/td][td][b]Blasters:[/b] No[/td][td][b]Props/Sabers:[/b] Yes[/td][/tr]',
            $result
        );
        $this->assertStringContainsString('[tr][td][b]Accessible:[/b] No[/td][td][/td][td][/td][/tr]', $result);
    }

    public function test_thread_template_appends_roster_when_provided(): void
    {
        $event = Event::factory()
            ->forForumBbcodeTemplate()
            ->create();

        $roster = "[table][tr][td]TK-12345[/td][/tr]\n[/table]";

        $result = ForumBBCodeHelper::threadTemplate($event, $roster);

        $this->assertStringContainsString('[size=5][b]'.ForumBBCodeHelper::emoji(Emoji::GROUP, 28).' Event Roster[/b][/size]'."\n".$roster, $result);
    }

    public function test_thread_template_leaves_out_the_roster_heading_without_a_roster(): void
    {
        $event = Event::factory()
            ->forForumBbcodeTemplate()
            ->create();

        $result = ForumBBCodeHelper::threadTemplate($event);

        $this->assertStringNotContainsString('Event Roster', $result);
    }

    public function test_thread_template_puts_guests_in_their_own_section_after_the_roster(): void
    {
        $event = Event::factory()
            ->forForumBbcodeTemplate()
            ->create();

        $roster = "[table][tr][td]TK-12345[/td][/tr]\n[/table]";
        $guests = "[table][tr][td]Leia Organa[/td][/tr]\n[/table]";

        $result = ForumBBCodeHelper::threadTemplate($event, $roster, $guests);

        $this->assertStringContainsString(
            $roster."\n\n[hr][/hr]\n[size=5][b]".ForumBBCodeHelper::emoji(Emoji::TICKET, 28)." Guests[/b][/size]\n".$guests,
            $result
        );
        $this->assertLessThan(strpos($result, 'CLICK HERE TO SIGN UP'), strpos($result, $guests));
    }

    public function test_thread_template_leaves_out_the_guests_heading_without_guests(): void
    {
        $event = Event::factory()
            ->forForumBbcodeTemplate()
            ->create();

        $result = ForumBBCodeHelper::threadTemplate($event, "[table][tr][td]TK-12345[/td][/tr]\n[/table]");

        $this->assertStringNotContainsString('Guests', $result);
    }

    public function test_guest_summary_is_empty_without_guests(): void
    {
        $event = Event::factory()->create();
        $shift = EventShift::factory()->forEvent($event)->create();
        EventTrooper::factory()->forEventShift($shift)->forTrooper(Trooper::factory()->create())->asGoing()->create();

        $this->assertSame('', ForumBBCodeHelper::guestSummary($event));
    }

    public function test_guest_summary_lists_single_shift_guests_with_their_host_in_sign_up_order(): void
    {
        $event = Event::factory()->create();
        $shift = EventShift::factory()->forEvent($event)->create();
        $host = Trooper::factory()->withDisplayName('TK-421')->withLegalName('Jane Doe')->create();

        EventGuest::factory()
            ->forEventShift($shift)
            ->forTrooper($host)
            ->withName('Han Solo')
            ->asCancelled()
            ->withSignedUpAt(Carbon::now()->subHour())
            ->create();
        EventGuest::factory()
            ->forEventShift($shift)
            ->forTrooper($host)
            ->withName('Leia Organa')
            ->asGoing()
            ->withSignedUpAt(Carbon::now()->subHours(2))
            ->create();

        $result = ForumBBCodeHelper::guestSummary($event);

        $this->assertSame(
            '[table][tr][td][b]Guest Name[/b][/td][td][b]Guest Of[/b][/td][td][b]Status[/b][/td][/tr]'
                ."\n[tr][td]Leia Organa[/td][td]Jane Doe (TK-421)[/td][td][i]Going[/i][/td][/tr]"
                ."\n[tr][td]Han Solo[/td][td]Jane Doe (TK-421)[/td][td][i]Cancelled[/i][/td][/tr]"
                ."\n[/table]",
            $result
        );
    }

    public function test_guest_summary_heads_only_the_shifts_that_have_guests(): void
    {
        $event = Event::factory()->create();

        $later_shift = EventShift::factory()
            ->forEvent($event)
            ->withShiftStartsAt(Carbon::parse('2026-07-11 12:00'))
            ->withShiftEndsAt(Carbon::parse('2026-07-11 16:00'))
            ->create();
        $earlier_shift = EventShift::factory()
            ->forEvent($event)
            ->withShiftStartsAt(Carbon::parse('2026-07-10 12:00'))
            ->withShiftEndsAt(Carbon::parse('2026-07-10 16:00'))
            ->create();
        $empty_shift = EventShift::factory()
            ->forEvent($event)
            ->withShiftStartsAt(Carbon::parse('2026-07-12 12:00'))
            ->withShiftEndsAt(Carbon::parse('2026-07-12 16:00'))
            ->create();

        EventGuest::factory()->forEventShift($later_shift)->withName('Han Solo')->create();
        EventGuest::factory()->forEventShift($earlier_shift)->withName('Leia Organa')->create();

        $result = ForumBBCodeHelper::guestSummary($event);

        $earlier_section = '[b][u]'.$earlier_shift->time_display."[/u][/b]\n[table]";
        $later_section = '[b][u]'.$later_shift->time_display."[/u][/b]\n[table]";

        $this->assertStringContainsString($earlier_section, $result);
        $this->assertStringContainsString($later_section, $result);
        $this->assertLessThan(strpos($result, $later_section), strpos($result, $earlier_section));
        $this->assertLessThan(strpos($result, 'Han Solo'), strpos($result, 'Leia Organa'));
        $this->assertStringNotContainsString($empty_shift->time_display, $result);
    }

    public function test_roster_summary_returns_fallback_when_no_signups(): void
    {
        $event = Event::factory()->create();
        EventShift::factory()->forEvent($event)->create();

        $result = ForumBBCodeHelper::rosterSummary($event);

        $this->assertSame('[center]No troopers are signed up for this event.[/center]', $result);
    }

    public function test_roster_summary_lists_single_shift_signups_without_shift_headers(): void
    {
        $event = Event::factory()->create();
        $shift = EventShift::factory()->forEvent($event)->create();

        $first_trooper = Trooper::factory()->create();
        $second_trooper = Trooper::factory()->create();

        EventTrooper::factory()
            ->forEventShift($shift)
            ->forTrooper($second_trooper)
            ->asGoing()
            ->withSignedUpAt(Carbon::now()->subHour())
            ->create();
        EventTrooper::factory()
            ->forEventShift($shift)
            ->forTrooper($first_trooper)
            ->asGoing()
            ->withSignedUpAt(Carbon::now()->subHours(2))
            ->create();

        $result = ForumBBCodeHelper::rosterSummary($event);

        $this->assertStringNotContainsString($shift->time_display, $result);
        $this->assertStringContainsString(
            '[tr][td]'.$first_trooper->display_name.'[/td]',
            $result
        );

        $first_position = strpos($result, $first_trooper->display_name);
        $second_position = strpos($result, $second_trooper->display_name);
        $this->assertLessThan($second_position, $first_position);
    }

    public function test_roster_summary_groups_signups_by_shift_with_headers(): void
    {
        $event = Event::factory()->create();

        $later_shift = EventShift::factory()
            ->forEvent($event)
            ->withShiftStartsAt(Carbon::parse('2026-07-11 12:00'))
            ->withShiftEndsAt(Carbon::parse('2026-07-11 16:00'))
            ->create();
        $earlier_shift = EventShift::factory()
            ->forEvent($event)
            ->withShiftStartsAt(Carbon::parse('2026-07-10 12:00'))
            ->withShiftEndsAt(Carbon::parse('2026-07-10 16:00'))
            ->create();

        $earlier_trooper = Trooper::factory()->create();
        $later_trooper = Trooper::factory()->create();

        EventTrooper::factory()
            ->forEventShift($earlier_shift)
            ->forTrooper($earlier_trooper)
            ->asGoing()
            ->withSignedUpAt(Carbon::now())
            ->create();
        EventTrooper::factory()
            ->forEventShift($later_shift)
            ->forTrooper($later_trooper)
            ->asGoing()
            ->withSignedUpAt(Carbon::now())
            ->create();

        $result = ForumBBCodeHelper::rosterSummary($event);

        $table_head = '[table][tr][td][b]Trooper Name[/b][/td][td][b]Costume[/b][/td][td][b]Status[/b][/td][/tr]';
        $expected_earlier_section = '[b][u]'.$earlier_shift->time_display."[/u][/b]\n".$table_head."\n"
            .'[tr][td]'.$earlier_trooper->display_name.'[/td]';
        $expected_later_section = '[b][u]'.$later_shift->time_display."[/u][/b]\n".$table_head."\n"
            .'[tr][td]'.$later_trooper->display_name.'[/td]';

        $this->assertStringContainsString($expected_earlier_section, $result);
        $this->assertStringContainsString($expected_later_section, $result);

        $earlier_position = strpos($result, $expected_earlier_section);
        $later_position = strpos($result, $expected_later_section);
        $this->assertLessThan($later_position, $earlier_position);
    }

    public function test_roster_summary_leaves_out_costumes_when_the_event_type_needs_none(): void
    {
        $event = Event::factory()->create([
            Event::EVENT_TYPE_ID => EventType::factory()->withoutCostumes()->create()->id,
        ]);
        $shift = EventShift::factory()->forEvent($event)->create();
        $trooper = Trooper::factory()->create();
        EventTrooper::factory()->forEventShift($shift)->forTrooper($trooper)->asGoing()->create();

        $result = ForumBBCodeHelper::rosterSummary($event);

        $this->assertStringContainsString(
            '[table][tr][td][b]Trooper Name[/b][/td][td][b]Status[/b][/td][/tr]'
                ."\n[tr][td]".$trooper->display_name.'[/td][td][i]Going[/i][/td][/tr]',
            $result
        );
        $this->assertStringNotContainsString('Costume', $result);
    }

    public function test_roster_summary_puts_the_real_name_first_and_the_username_after_it(): void
    {
        $event = Event::factory()->create();
        $shift = EventShift::factory()->forEvent($event)->create();
        $trooper = Trooper::factory()->withLegalName('Jane Doe')->withDisplayName('TK-421')->create();
        EventTrooper::factory()->forEventShift($shift)->forTrooper($trooper)->asGoing()->create();

        $result = ForumBBCodeHelper::rosterSummary($event);

        $this->assertStringContainsString('[tr][td]Jane Doe (TK-421)[/td]', $result);
    }

    public function test_roster_summary_shows_the_name_once_when_the_real_name_and_username_match(): void
    {
        $event = Event::factory()->create();
        $shift = EventShift::factory()->forEvent($event)->create();
        $trooper = Trooper::factory()->withLegalName('Jane Doe')->withDisplayName('Jane Doe')->create();
        EventTrooper::factory()->forEventShift($shift)->forTrooper($trooper)->asGoing()->create();

        $result = ForumBBCodeHelper::rosterSummary($event);

        $this->assertStringContainsString('[tr][td]Jane Doe[/td]', $result);
        $this->assertStringNotContainsString('(Jane Doe)', $result);
    }

    public function test_roster_summary_escapes_names_for_bbcode(): void
    {
        $event = Event::factory()->create();
        $shift = EventShift::factory()->forEvent($event)->create();
        $trooper = Trooper::factory()->withLegalName('Jane [b]Doe')->withDisplayName('TK-421')->create();
        EventTrooper::factory()->forEventShift($shift)->forTrooper($trooper)->asGoing()->create();

        $result = ForumBBCodeHelper::rosterSummary($event);

        $this->assertStringNotContainsString('Jane [b]Doe', $result);
        $this->assertStringContainsString('(TK-421)[/td]', $result);
    }

    public function test_roster_summary_notes_empty_shifts_in_multi_shift_events(): void
    {
        $event = Event::factory()->create();

        $filled_shift = EventShift::factory()
            ->forEvent($event)
            ->withShiftStartsAt(Carbon::parse('2026-07-10 12:00'))
            ->withShiftEndsAt(Carbon::parse('2026-07-10 16:00'))
            ->create();
        $empty_shift = EventShift::factory()
            ->forEvent($event)
            ->withShiftStartsAt(Carbon::parse('2026-07-11 12:00'))
            ->withShiftEndsAt(Carbon::parse('2026-07-11 16:00'))
            ->create();

        EventTrooper::factory()
            ->forEventShift($filled_shift)
            ->forTrooper(Trooper::factory()->create())
            ->asGoing()
            ->withSignedUpAt(Carbon::now())
            ->create();

        $result = ForumBBCodeHelper::rosterSummary($event);

        $this->assertStringContainsString(
            '[b][u]'.$empty_shift->time_display."[/u][/b]\n[center]No troopers are signed up for this shift.[/center]",
            $result
        );
    }

    public function test_emoji_is_a_sized_image_of_the_drawn_emoji(): void
    {
        $this->assertSame(
            '[img width="28px"]'.asset('img/emoji/pin.png').'[/img]',
            ForumBBCodeHelper::emoji(Emoji::PIN, 28)
        );
    }
}
