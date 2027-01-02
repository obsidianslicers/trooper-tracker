<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Tests;

use App\Enums\EventTrooperStatus;
use App\Models\Costume;
use App\Models\Event;
use App\Models\EventGuest;
use App\Models\EventShift;
use App\Models\EventTrooper;
use App\Models\Trooper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use TroopTracker\Plugins\Xenforo\Http\Controllers\ForumApi\ListForumTroopersController;
use TroopTracker\Plugins\Xenforo\Http\Controllers\ForumApi\ListForumUpcomingEventsController;
use TroopTracker\Plugins\Xenforo\Http\Controllers\ForumApi\ShowForumEventController;
use TroopTracker\Plugins\Xenforo\Http\Middleware\RequireForumKey;

/**
 * @see RequireForumKey
 * @see ShowForumEventController
 * @see ListForumUpcomingEventsController
 * @see ListForumTroopersController
 */
class ForumApiTest extends TestCase
{
    use RefreshDatabase;
    use UsesXenforoPlugin;

    private const KEY = 'forum-key-123';

    protected function setUp(): void
    {
        parent::setUp();

        $this->enableXenforo();
        config(['plugins.xenforo.forum_key' => self::KEY]);
    }

    public function test_forum_api_needs_the_forum_key(): void
    {
        $event = Event::factory()->create();

        $this->getJson(route('plugins.xenforo.forum-api.events.show', $event))->assertNotFound();
        $this->getJson(route('plugins.xenforo.forum-api.events.show', $event), [RequireForumKey::HEADER => 'wrong'])
            ->assertNotFound();
    }

    public function test_forum_api_is_off_without_a_key_set(): void
    {
        config(['plugins.xenforo.forum_key' => null]);
        $event = Event::factory()->create();

        $this->getJson(route('plugins.xenforo.forum-api.events.show', $event), [RequireForumKey::HEADER => ''])
            ->assertNotFound();
    }

    public function test_event_box_shows_spots_left_and_whether_the_reader_is_signed_up(): void
    {
        $event = Event::factory()->create([Event::NAME => 'Hospital Visit', Event::TROOPERS_ALLOWED => 10]);
        $shift = $event->event_shifts()->first() ?? EventShift::factory()->forEvent($event)->create();
        $going = Trooper::factory()->asActive()->create();
        $reader = Trooper::factory()->asActive()->create();
        EventTrooper::factory()->forEventShift($shift)->forTrooper($going)->asGoing()->asNotHandler()->create();

        $response = $this->getJson(
            route('plugins.xenforo.forum-api.events.show', ['event' => $event, 'trackerid' => $going->id]),
            [RequireForumKey::HEADER => self::KEY],
        );

        $response->assertOk()
            ->assertJsonPath('event.name', 'Hospital Visit')
            ->assertJsonPath('event.is_open', true)
            ->assertJsonPath('event.path', route('events.display', $event, false))
            ->assertJsonPath('event.shifts.0.spots_left', 9)
            ->assertJsonPath('event.signed_up', true);

        $this->getJson(
            route('plugins.xenforo.forum-api.events.show', ['event' => $event, 'trackerid' => $reader->id]),
            [RequireForumKey::HEADER => self::KEY],
        )->assertJsonPath('event.signed_up', false);
    }

    public function test_event_box_shows_only_the_times_of_a_shift_on_the_event_day(): void
    {
        $start = now()->addWeek()->setTime(10, 0);
        $event = Event::factory()->withEventStart($start)->create();
        $event->event_shifts()->delete();
        EventShift::factory()->forEvent($event)
            ->withShiftStartsAt($start->copy())
            ->withShiftEndsAt($start->copy()->setTime(13, 0))
            ->create();
        $next_day = EventShift::factory()->forEvent($event)
            ->withShiftStartsAt($start->copy()->addDay())
            ->withShiftEndsAt($start->copy()->addDay()->setTime(13, 0))
            ->create();

        $this->getJson(
            route('plugins.xenforo.forum-api.events.show', ['event' => $event]),
            [RequireForumKey::HEADER => self::KEY],
        )->assertOk()
            ->assertJsonPath('event.shifts.0.time', '10:00am - 1:00pm')
            ->assertJsonPath('event.shifts.1.time', $next_day->shift_starts_at->format('D, M j').' · 10:00am - 1:00pm');
    }

    public function test_event_box_has_each_shifts_live_roster_in_sign_up_order(): void
    {
        $event = Event::factory()->create();
        $shift = $event->event_shifts()->first() ?? EventShift::factory()->forEvent($event)->create();
        $jane = Trooper::factory()->withDisplayName('TK-421')->withLegalName('Jane Doe')->create();
        $handler = Trooper::factory()->withDisplayName('Han')->withLegalName('Han')->create();
        EventTrooper::factory()->forEventShift($shift)->forTrooper($handler)
            ->state([EventTrooper::IS_HANDLER => true])->asGoing()->withSignedUpAt(now()->subDay())->create();
        EventTrooper::factory()->forEventShift($shift)->forTrooper($jane)->asNotHandler()
            ->withCostume(Costume::factory()->withName('Shadow Trooper')->create())
            ->asGoing()->withSignedUpAt(now())->create();
        EventGuest::factory()->forEventShift($shift)->forTrooper($jane)->withName('Leia Organa')->asGoing()->create();

        $this->getJson(
            route('plugins.xenforo.forum-api.events.show', ['event' => $event, 'trackerid' => $jane->id]),
            [RequireForumKey::HEADER => self::KEY],
        )->assertOk()
            ->assertJsonPath('event.shifts.0.mine', 'Going')
            ->assertJsonPath('event.shifts.0.roster', [
                ['name' => 'Han', 'costume' => 'Handler', 'status' => 'Going'],
                ['name' => 'Jane Doe (TK-421)', 'costume' => 'Shadow Trooper', 'status' => 'Going'],
            ])
            ->assertJsonPath('event.shifts.0.guests', [
                ['name' => 'Leia Organa', 'guest_of' => 'Jane Doe (TK-421)', 'status' => 'Going'],
            ]);
    }

    public function test_thread_event_box_finds_the_event_by_its_forum_thread(): void
    {
        $event = $this->linkThread(Event::factory()->create([Event::NAME => 'Parade']), 555, 556);

        $this->getJson(
            route('plugins.xenforo.forum-api.threads.show', ['thread_id' => 555]),
            [RequireForumKey::HEADER => self::KEY],
        )->assertOk()->assertJsonPath('event.id', $event->id)->assertJsonPath('event.name', 'Parade');

        $this->getJson(
            route('plugins.xenforo.forum-api.threads.show', ['thread_id' => 999]),
            [RequireForumKey::HEADER => self::KEY],
        )->assertNotFound();
    }

    public function test_event_box_carries_the_details_and_thread_the_post_used_to_show(): void
    {
        $event = $this->linkThread(Event::factory()->create([
            Event::VENUE_ADDRESS => '4800 US-301, Tampa, FL',
            Event::EVENT_WEBSITE => 'https://example.com/con',
            Event::EXPECTED_ATTENDEES => 5000,
            Event::ALLOW_BLASTERS => true,
            Event::ALLOW_PROPS => false,
            Event::AMENITIES => 'Private **secure** rooms',
            Event::COMMENTS => 'Bring water',
            Event::REFERRED_BY => 'Forum test',
        ]), 555, 556);

        $this->getJson(route('plugins.xenforo.forum-api.events.show', $event), [RequireForumKey::HEADER => self::KEY])
            ->assertOk()
            ->assertJsonPath('event.thread_id', 555)
            ->assertJsonPath('event.details.venue_address', '4800 US-301, Tampa, FL')
            ->assertJsonPath('event.details.event_website', 'https://example.com/con')
            ->assertJsonPath('event.details.expected_attendees', 5000)
            ->assertJsonPath('event.details.allow_blasters', true)
            ->assertJsonPath('event.details.allow_props', false)
            ->assertJsonPath('event.details.amenities', 'Private [b]secure[/b] rooms')
            ->assertJsonPath('event.details.comments', 'Bring water')
            ->assertJsonPath('event.details.referred_by', 'Forum test');
    }

    public function test_upcoming_events_leave_out_the_details(): void
    {
        Event::factory()->withEventStart(now()->addDays(3))->create();

        $this->getJson(route('plugins.xenforo.forum-api.events.index'), [RequireForumKey::HEADER => self::KEY])
            ->assertOk()
            ->assertJsonMissingPath('events.0.details')
            ->assertJsonMissingPath('events.0.thread_id');
    }

    public function test_event_box_hides_drafts(): void
    {
        $event = Event::factory()->asDraft()->create();

        $this->getJson(route('plugins.xenforo.forum-api.events.show', $event), [RequireForumKey::HEADER => self::KEY])
            ->assertNotFound();
    }

    public function test_upcoming_events_are_the_next_open_ones_soonest_first(): void
    {
        $later = Event::factory()->withEventStart(now()->addDays(10))->create([Event::NAME => 'Later']);
        $sooner = Event::factory()->withEventStart(now()->addDays(2))->create([Event::NAME => 'Sooner']);
        EventShift::factory()->forEvent($sooner)->create();
        Event::factory()->withEventStart(now()->subDays(2))->create([Event::NAME => 'Past']);
        Event::factory()->asDraft()->withEventStart(now()->addDays(3))->create([Event::NAME => 'Draft']);

        $response = $this->getJson(
            route('plugins.xenforo.forum-api.events.index', ['limit' => 5]),
            [RequireForumKey::HEADER => self::KEY],
        );

        $response->assertOk();
        $this->assertSame(['Sooner', 'Later'], array_column($response->json('events'), 'name'));
        $this->assertSame([$sooner->id, $later->id], array_column($response->json('events'), 'id'));
        $this->assertNotEmpty($response->json('events.0.shifts'));
        $this->assertStringNotContainsString('"roster"', $response->getContent());
    }

    public function test_trooper_cards_leave_out_minors_and_troopers_who_are_not_active(): void
    {
        $active = Trooper::factory()->asActive()->create();
        $minor = Trooper::factory()->asActive()->asMinor()->create();
        $retired = Trooper::factory()->asRetired()->create();

        $response = $this->getJson(
            route('plugins.xenforo.forum-api.troopers.index', ['ids' => "{$active->id},{$minor->id},{$retired->id}"]),
            [RequireForumKey::HEADER => self::KEY],
        );

        $response->assertOk()
            ->assertJsonPath("troopers.{$active->id}.path", route('service-records.trooper', $active, false));
        $this->assertSame([$active->id], array_keys($response->json('troopers')));
    }

    public function test_next_troop_is_the_readers_soonest_shift_they_are_going_to(): void
    {
        $trooper = Trooper::factory()->asActive()->create();
        $start = now()->addDays(3)->setTime(10, 0);
        foreach (['Sooner but cancelled' => 1, 'Next one' => 3, 'Much later' => 20] as $name => $days)
        {
            $event = Event::factory()->withEventStart(now()->addDays($days))->create([Event::NAME => $name]);
            $event->event_shifts()->delete();
            $shift = EventShift::factory()->forEvent($event)
                ->withShiftStartsAt(now()->addDays($days)->setTime(10, 0))
                ->withShiftEndsAt(now()->addDays($days)->setTime(13, 0))
                ->create();
            $sign_up = EventTrooper::factory()->forEventShift($shift)->forTrooper($trooper)->asNotHandler();
            ($days === 1 ? $sign_up->state([EventTrooper::STATUS => EventTrooperStatus::CANCELLED]) : $sign_up->asGoing())->create();
        }

        $response = $this->getJson(
            route('plugins.xenforo.forum-api.next-troop.show', ['trackerid' => $trooper->id]),
            [RequireForumKey::HEADER => self::KEY],
        );

        $response->assertOk()
            ->assertJsonPath('next_troop.name', 'Next one')
            ->assertJsonPath('next_troop.when', $start->format('D, M j').' · 10:00am');
        $this->getJson(
            route('plugins.xenforo.forum-api.next-troop.show', ['trackerid' => 999999]),
            [RequireForumKey::HEADER => self::KEY],
        )->assertOk()->assertJsonPath('next_troop', null);
    }

    public function test_themes_give_each_tracker_themes_colours_from_theme_css(): void
    {
        $response = $this->getJson(
            route('plugins.xenforo.forum-api.themes.index'),
            [RequireForumKey::HEADER => self::KEY],
        )->assertOk();

        $rebel = collect($response->json('themes'))->firstWhere('key', 'rebel');

        $this->assertCount(count(\App\Enums\TrooperTheme::cases()), $response->json('themes'));
        $this->assertSame('#ff9900', $rebel['colors']['primary']);
        $this->assertSame('#0d0f0d', $rebel['colors']['body_bg']);
        $this->assertSame('Permanent Marker', $rebel['heading_font']);
        $this->assertSame(
            ['stormtrooper'],
            collect($response->json('themes'))->where('is_default', true)->pluck('key')->all(),
        );
    }

    public function test_trooper_themes_give_each_asked_troopers_theme(): void
    {
        $sith = Trooper::factory()->create([Trooper::THEME => 'sith']);
        $plain = Trooper::factory()->create();

        $this->getJson(
            route('plugins.xenforo.forum-api.trooper-themes.index', ['ids' => "{$sith->id},{$plain->id},999999"]),
            [RequireForumKey::HEADER => self::KEY],
        )->assertOk()->assertExactJson(['themes' => [
            (string) $sith->id => 'sith',
            (string) $plain->id => 'stormtrooper',
        ]]);
    }

    public function test_trooper_themes_need_the_forum_key(): void
    {
        $this->getJson(route('plugins.xenforo.forum-api.trooper-themes.index', ['ids' => '1']))
            ->assertNotFound();
    }
}
