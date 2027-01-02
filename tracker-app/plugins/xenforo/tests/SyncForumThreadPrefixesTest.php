<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Tests;

use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;
use TroopTracker\Plugins\Xenforo\Jobs\SyncForumThreadPrefixesJob;
use TroopTracker\Plugins\Xenforo\Jobs\UpdateEventThreadPrefixesJob;
use TroopTracker\Plugins\Xenforo\Messages\Commands\SyncForumThreadPrefixes;
use TroopTracker\Plugins\Xenforo\Models\OrganizationForum;
use TroopTracker\Plugins\Xenforo\Services\XenforoService;
use TroopTracker\Plugins\Xenforo\Support\ForumThreadPrefix;

/**
 * @see SyncForumThreadPrefixes
 * @see UpdateEventThreadPrefixesJob
 */
class SyncForumThreadPrefixesTest extends TestCase
{
    use RefreshDatabase;
    use UsesXenforoPlugin;

    private const PREFIXES = ['open' => 21, 'full' => 22, 'cancelled' => 23, 'completed' => 24];

    protected function setUp(): void
    {
        parent::setUp();

        $this->enableXenforo();
        config(['plugins.xenforo.use_prefixes' => true]);
        config([
            'plugins.xenforo.base_url' => 'https://xf.test',
            'plugins.xenforo.api_key' => 'key-1',
            'plugins.xenforo.prefixes' => [],
        ]);
        $this->createForumOrganization([OrganizationForum::EVENT_FORUM_ID => 42]);
    }

    private function fakeForum(bool $makes_prefixes = true): void
    {
        Http::fake([
            'https://xf.test/api/trooper-api/version' => Http::response([
                'version' => $makes_prefixes ? '1.3.1' : '1.3.0',
                'thread_prefixes' => $makes_prefixes,
            ]),
            'https://xf.test/api/trooper-api/thread-prefixes' => Http::response([
                'success' => true,
                'prefixes' => self::PREFIXES,
            ]),
        ]);
    }

    public function test_the_forum_makes_the_prefixes_for_the_event_forums_and_threads_are_labelled_once(): void
    {
        Queue::fake();
        $this->fakeForum();

        SyncForumThreadPrefixes::call();
        SyncForumThreadPrefixes::call();

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://xf.test/api/trooper-api/thread-prefixes'
            && $request['node_ids'] === [42]);
        $this->assertSame(self::PREFIXES, ForumThreadPrefix::ids());
        Queue::assertPushed(UpdateEventThreadPrefixesJob::class, 1);
    }

    public function test_saving_prefix_ids_in_the_settings_labels_the_threads_again(): void
    {
        Queue::fake();
        $this->fakeForum();
        SyncForumThreadPrefixes::call();

        config(['plugins.xenforo.prefixes.open' => 5]);
        SyncForumThreadPrefixes::call();

        Queue::assertPushed(UpdateEventThreadPrefixesJob::class, 2);
    }

    public function test_an_older_add_on_is_not_asked_and_nothing_is_labelled(): void
    {
        Queue::fake();
        $this->fakeForum(makes_prefixes: false);

        SyncForumThreadPrefixes::call();

        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), 'thread-prefixes'));
        $this->assertFalse(ForumThreadPrefix::configured());
        Queue::assertNothingPushed();
    }

    public function test_the_command_says_so_when_the_forum_gives_no_prefixes(): void
    {
        Http::fake([
            'https://xf.test/api/trooper-api/version' => Http::response(['thread_prefixes' => true]),
            'https://xf.test/api/trooper-api/thread-prefixes' => Http::response(['message' => 'error'], 500),
        ]);

        $this->artisan('xenforo:sync-thread-prefixes')
            ->expectsOutputToContain('The forum add-on gave no thread prefixes')
            ->assertFailed();
    }

    public function test_the_command_succeeds_when_the_forum_gives_the_prefixes(): void
    {
        Queue::fake();
        $this->fakeForum();

        $this->artisan('xenforo:sync-thread-prefixes')
            ->expectsOutputToContain('Forum thread prefixes synchronized.')
            ->assertSuccessful();
    }

    public function test_turning_prefixes_off_stops_asking_the_forum_and_setting_them(): void
    {
        Queue::fake();
        $this->fakeForum();
        config(['plugins.xenforo.use_prefixes' => false, 'plugins.xenforo.prefixes.open' => 5]);

        $this->artisan('xenforo:sync-thread-prefixes')
            ->expectsOutputToContain('Thread prefixes are turned off')
            ->assertSuccessful();

        Http::assertNothingSent();
        Queue::assertNothingPushed();
        $this->assertNull(ForumThreadPrefix::for(Event::factory()->create()));
    }

    public function test_switching_prefixes_back_on_relabels_threads_once(): void
    {
        Queue::fake();
        $this->fakeForum();
        config(['plugins.xenforo.prefixes.open' => 5]);

        SyncForumThreadPrefixes::call();
        config(['plugins.xenforo.use_prefixes' => false]);
        SyncForumThreadPrefixes::call();
        config(['plugins.xenforo.use_prefixes' => true]);
        SyncForumThreadPrefixes::call();

        Queue::assertPushed(UpdateEventThreadPrefixesJob::class, 2);
    }

    public function test_a_new_event_forum_relabels_threads_even_when_the_prefixes_are_the_same(): void
    {
        $this->fakeForum();
        SyncForumThreadPrefixes::call();
        Queue::fake();

        (new SyncForumThreadPrefixesJob)->handle();
        Queue::assertNothingPushed();

        (new SyncForumThreadPrefixesJob(relabel: true))->handle();
        Queue::assertPushed(UpdateEventThreadPrefixesJob::class, 1);
    }

    public function test_the_job_sets_the_prefix_on_upcoming_threads_only(): void
    {
        Cache::forever(ForumThreadPrefix::FORUM_PREFIXES_CACHE, self::PREFIXES);
        $upcoming = $this->linkThread(Event::factory()->asCancelled()->create([
            Event::EVENT_START => now()->addDays(2),
            Event::EVENT_END => now()->addDays(2)->addHours(3),
        ]), 101, 201);
        $past = Event::factory()->asCancelled()->create([
            Event::EVENT_START => now()->subDays(3),
            Event::EVENT_END => now()->subDays(2),
        ]);
        $this->linkThread($past, 102, 202);

        $xenforo = $this->mock(XenforoService::class);
        $xenforo->shouldReceive('update_thread')->once()->withArgs(
            fn (int $thread_id, string $title, ?int $prefix_id): bool => $thread_id === 101 && $prefix_id === 23
        )->andReturn(['status' => 200]);
        $xenforo->shouldNotReceive('update_post');

        (new UpdateEventThreadPrefixesJob)->handle($xenforo);

        $this->assertNotNull($upcoming);
    }
}
