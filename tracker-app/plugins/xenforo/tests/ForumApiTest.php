<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Tests;

use App\Models\Event;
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
            ->assertJsonPath('event.shifts.1.time', $next_day->time_display);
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
        Event::factory()->withEventStart(now()->subDays(2))->create([Event::NAME => 'Past']);
        Event::factory()->asDraft()->withEventStart(now()->addDays(3))->create([Event::NAME => 'Draft']);

        $response = $this->getJson(
            route('plugins.xenforo.forum-api.events.index', ['limit' => 5]),
            [RequireForumKey::HEADER => self::KEY],
        );

        $response->assertOk();
        $this->assertSame(['Sooner', 'Later'], array_column($response->json('events'), 'name'));
        $this->assertSame([$sooner->id, $later->id], array_column($response->json('events'), 'id'));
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
}
