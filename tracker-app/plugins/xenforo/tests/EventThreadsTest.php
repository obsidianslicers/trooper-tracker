<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Tests;

use App\Enums\EventStatus;
use App\Events\EventClosed;
use App\Events\EventPosted;
use App\Models\Event;
use App\Models\EventType;
use App\Models\OauthLogin;
use App\Models\Trooper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;
use TroopTracker\Plugins\Xenforo\Auth\XenforoLoginProvider;
use TroopTracker\Plugins\Xenforo\Listeners\ArchiveEventThread;
use TroopTracker\Plugins\Xenforo\Listeners\CreateEventThread;
use TroopTracker\Plugins\Xenforo\Models\EventThread;
use TroopTracker\Plugins\Xenforo\Models\OrganizationForum;
use TroopTracker\Plugins\Xenforo\Services\ForumThreadMessageService;
use TroopTracker\Plugins\Xenforo\Services\XenforoService;

class EventThreadsTest extends TestCase
{
    use RefreshDatabase;
    use UsesXenforoPlugin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enableXenforo();
        config([
            'plugins.xenforo.base_url' => 'https://forums.example.com',
            'plugins.xenforo.api_key' => 'abc',
        ]);
    }

    public function test_posting_an_event_creates_its_thread_with_the_date_in_front_of_the_title(): void
    {
        $organization = $this->createForumOrganization([OrganizationForum::EVENT_FORUM_ID => 42]);
        $creator = Trooper::factory()->create();
        $event = Event::factory()
            ->withOrganization($organization)
            ->withCreatedByTrooper($creator)
            ->create([
                Event::NAME => 'Hospital Visit',
                Event::EVENT_START => '2026-03-14 10:00:00',
                Event::EVENT_END => '2026-03-14 12:00:00',
            ]);

        $messages = Mockery::mock(ForumThreadMessageService::class);
        $messages->shouldReceive('buildThreadMessage')->once()->andReturn('[b]Thread[/b]');

        $xenforo = Mockery::mock(XenforoService::class);
        $xenforo->shouldReceive('forum_shows_live_event_box')->andReturn(false);
        $xenforo->shouldReceive('resolve_user_id_for_trooper')
            ->once()
            ->with($creator->id)
            ->andReturn(9876);
        $xenforo->shouldReceive('create_thread')
            ->once()
            ->with(42, '2026/03/14 Sat - Hospital Visit', '[b]Thread[/b]', 9876, null)
            ->andReturn([
                'status' => 201,
                'body' => ['thread' => ['thread_id' => 321, 'first_post_id' => 654]],
            ]);

        (new CreateEventThread($xenforo, $messages))->handle(new EventPosted($event));

        $thread = EventThread::forEvent($event->id);
        $this->assertSame(321, $thread->thread_id);
        $this->assertSame(654, $thread->post_id);
        $this->assertFalse($thread->has_live_box);
        $this->assertSame(EventThread::hashPost('[b]Thread[/b]'), $thread->post_hash);
    }

    public function test_posting_skips_events_that_opted_out_or_already_have_a_thread(): void
    {
        $organization = $this->createForumOrganization([OrganizationForum::EVENT_FORUM_ID => 42]);
        $opted_out = $this->linkThread(
            Event::factory()->withOrganization($organization)->create(),
            null,
            null,
            false,
        );
        $linked = $this->linkThread(
            Event::factory()->withOrganization($organization)->create(),
            5,
            6,
        );

        $xenforo = Mockery::mock(XenforoService::class);
        $xenforo->shouldNotReceive('create_thread');
        $subject = new CreateEventThread($xenforo, Mockery::mock(ForumThreadMessageService::class));

        $subject->handle(new EventPosted($opted_out));
        $subject->handle(new EventPosted($linked));
    }

    public function test_closing_an_event_moves_its_thread_to_the_archive_forum(): void
    {
        $organization = $this->createForumOrganization([OrganizationForum::ARCHIVE_FORUM_ID => 77]);
        $event = $this->linkThread(
            Event::factory()->withOrganization($organization)->create(),
            321,
            654,
        );

        $xenforo = Mockery::mock(XenforoService::class);
        $xenforo->shouldReceive('move_thread')->once()->with(321, 77)->andReturn(['status' => 200]);

        (new ArchiveEventThread($xenforo))->handle(new EventClosed($event));
    }

    public function test_event_form_saves_the_thread_fields(): void
    {
        Queue::fake();
        $trooper = Trooper::factory()->asSystemOwner()->create();
        $event = Event::factory()->state([Event::STATUS => EventStatus::DRAFT])->create();

        $this->actingAs($trooper)->post('/admin/events/'.$event->id, [
            'name' => 'Imperial Muster',
            Event::EVENT_TYPE_ID => EventType::idNamed('Regular'),
            'status' => EventStatus::DRAFT->value,
            'organization_id' => $event->organization_id,
            'event_start' => now()->addDays(7)->format('Y-m-d H:i:s'),
            'event_end' => now()->addDays(7)->addHours(4)->format('Y-m-d H:i:s'),
            'xenforo_create_thread' => 0,
            'xenforo_thread_id' => 321,
            'xenforo_post_id' => '',
        ])->assertOk();

        $thread = EventThread::forEvent($event->id);
        $this->assertFalse($thread->should_create_thread);
        $this->assertSame(321, $thread->thread_id);
        $this->assertNull($thread->post_id);
    }

    public function test_event_page_shows_the_thread_fields_on_its_overview(): void
    {
        $trooper = Trooper::factory()->asSystemOwner()->create();
        $event = $this->linkThread(Event::factory()->create(), 321, 654);

        $response = $this->actingAs($trooper)->get(route('admin.events.edit', $event));

        $response->assertInertia(fn ($page) => $page
            ->where('overview.plugin_fields', fn (string $html): bool => str_contains($html, 'name="xenforo_thread_id"')
                && str_contains($html, 'value="321"')
                && str_contains($html, 'Forum thread: #321')));
    }

    public function test_create_event_leaves_out_the_thread_ids_the_forum_fills_in(): void
    {
        $trooper = Trooper::factory()->asSystemOwner()->create();

        $response = $this->actingAs($trooper)->get(route('admin.events.create'));

        $response->assertInertia(fn ($page) => $page
            ->where('plugin_fields', fn (string $html): bool => str_contains($html, 'name="xenforo_create_thread"')
                && !str_contains($html, 'name="xenforo_thread_id"')
                && !str_contains($html, 'name="xenforo_post_id"')));
    }

    public function test_event_page_offers_forum_smilies_in_the_comments_editor(): void
    {
        $trooper = Trooper::factory()->asSystemOwner()->create();
        $event = Event::factory()->create();

        $this->mock(XenforoService::class, function (MockInterface $mock): void
        {
            $mock->shouldReceive('get_smilies')->andReturn([[
                'smilie_id' => 1,
                'title' => 'Smile',
                'smilie_text' => [':)', ':-)'],
                'image_url' => 'https://forums.example.com/smile.png',
                'image_url_2x' => '',
            ]]);
        });

        $response = $this->actingAs($trooper)->get(route('admin.events.edit', $event));

        $response->assertInertia(fn ($page) => $page
            ->where('overview.smilies', [[
                'title' => 'Smile',
                'code' => ':)',
                'image_url' => 'https://forums.example.com/smile.png',
            ]]));
    }

    public function test_event_page_shows_forum_comments_and_post_button(): void
    {
        $trooper = Trooper::factory()->asActive()->withVerifiedEmail()->create();
        $event = $this->linkThread(Event::factory()->create(), 321, 654);

        $this->mock(XenforoService::class, function (MockInterface $mock): void
        {
            $mock->shouldReceive('get_smilies')->andReturn([]);
            $mock->shouldReceive('get_thread_posts')
                ->once()
                ->with(321, 654, 50, 20)
                ->andReturn([['username' => 'TK-421', 'message' => 'See you there']]);
            $mock->shouldReceive('resolve_user_id_for_trooper')->andReturn(99);
        });

        $response = $this->actingAs($trooper)->get(route('events.display', $event));

        $response->assertInertia(fn ($page) => $page
            ->component('events/Display')
            ->where('event_slots', function ($slots) use ($event): bool
            {
                $discussion = (string) collect($slots)->get('events.display.discussion');
                $share = (string) collect($slots)->get('events.display.share-buttons');

                return str_contains($discussion, 'Forum Comments')
                    && str_contains($discussion, 'See you there')
                    && str_contains($discussion, 'action="'.route('events.forum-reply', $event).'"')
                    && str_contains($discussion, 'data-inertia-form')
                    && str_contains($share, 'https://forums.example.com/posts/654/');
            }));
    }

    public function test_event_page_asks_a_trooper_without_a_forum_account_to_link_it_before_replying(): void
    {
        $trooper = Trooper::factory()->asActive()->withVerifiedEmail()->create();
        $event = $this->linkThread(Event::factory()->create(), 321, 654);

        $this->mock(XenforoService::class, function (MockInterface $mock) use ($trooper): void
        {
            $mock->shouldReceive('get_smilies')->andReturn([]);
            $mock->shouldReceive('get_thread_posts')->andReturn([]);
            $mock->shouldReceive('resolve_user_id_for_trooper')->with($trooper->id)->andReturn(null);
        });

        $response = $this->actingAs($trooper)->get(route('events.display', $event));

        $response->assertInertia(fn ($page) => $page
            ->where('event_slots', function ($slots) use ($event): bool
            {
                $discussion = (string) collect($slots)->get('events.display.discussion');

                return str_contains($discussion, 'Link your forum account to reply.')
                    && !str_contains($discussion, route('events.forum-reply', $event));
            }));
    }

    public function test_forum_comments_show_the_posters_real_name_on_hover(): void
    {
        $viewer = Trooper::factory()->asActive()->withVerifiedEmail()->create();
        $poster = Trooper::factory()->asActive()->create(['legal_name' => 'Luke Skywalker']);
        OauthLogin::create([
            OauthLogin::TROOPER_ID => $poster->id,
            OauthLogin::PROVIDER => XenforoLoginProvider::KEY,
            OauthLogin::PROVIDER_ID => '55',
        ]);
        $by_profile = Trooper::factory()->asActive()->create(['legal_name' => 'Han Solo']);
        $event = $this->linkThread(Event::factory()->create(), 321, 654);

        $this->mock(XenforoService::class, function (MockInterface $mock) use ($by_profile): void
        {
            $mock->shouldReceive('get_smilies')->andReturn([]);
            $mock->shouldReceive('get_thread_posts')->andReturn([
                // Known by their forum login.
                ['post_id' => 1, 'user_id' => 55, 'username' => 'TK-421', 'avatar_url' => 'https://forums.example.com/a.png', 'message' => 'Known poster'],
                // Known by the trackerid field on their forum profile.
                ['post_id' => 2, 'user_id' => 77, 'tracker_id' => $by_profile->id, 'username' => 'Smuggler', 'message' => 'Profile poster'],
                ['post_id' => 3, 'user_id' => 99, 'username' => 'Stranger', 'message' => 'Unknown poster'],
            ]);
            $mock->shouldReceive('resolve_user_id_for_trooper')->andReturn(null);
        });

        $response = $this->actingAs($viewer)->get(route('events.display', $event));

        $response->assertInertia(fn ($page) => $page
            ->where('event_slots', function ($slots): bool
            {
                $discussion = (string) collect($slots)->get('events.display.discussion');

                // Once on the avatar and once on the username, and only for the poster the tracker knows.
                return substr_count($discussion, 'data-bs-title="Luke Skywalker"') === 2
                    && substr_count($discussion, 'data-bs-title="Han Solo"') === 1
                    && str_contains($discussion, 'Stranger');
            }));
    }
}
