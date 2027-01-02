<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Tests;

use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;
use TroopTracker\Plugins\Xenforo\Enums\ThreadPrefixSyncOutcome;
use TroopTracker\Plugins\Xenforo\Jobs\SyncForumThreadPrefixesJob;
use TroopTracker\Plugins\Xenforo\Jobs\UpdateEventThreadPrefixesJob;
use TroopTracker\Plugins\Xenforo\Messages\Commands\SyncForumThreadPrefixes;
use TroopTracker\Plugins\Xenforo\Models\EventThread;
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
        Storage::fake('local');
        config(['plugins.xenforo.use_prefixes' => true]);
        config([
            'plugins.xenforo.base_url' => 'https://xf.test',
            'plugins.xenforo.api_key' => 'key-1',
            'plugins.xenforo.prefixes' => [],
        ]);
        OrganizationForum::withoutEvents(
            fn () => $this->createForumOrganization([OrganizationForum::EVENT_FORUM_ID => 42]),
        );
    }

    /**
     * @param  array<string, mixed>  $thread_body
     */
    private function fakeForum(
        bool $makes_prefixes = true,
        int $thread_status = 200,
        array $thread_body = ['success' => true],
    ): void {
        Http::fake([
            'https://xf.test/api/trooper-api/version' => Http::response([
                'version' => $makes_prefixes ? '1.3.1' : '1.3.0',
                'thread_prefixes' => $makes_prefixes,
            ]),
            'https://xf.test/api/trooper-api/thread-prefixes' => Http::response([
                'success' => true,
                'prefixes' => self::PREFIXES,
            ]),
            'https://xf.test/api/threads/*' => Http::response($thread_body, $thread_status),
        ]);
    }

    private function upcomingThread(int $thread_id): void
    {
        $event = Event::factory()->create([
            Event::EVENT_START => now()->addDays(2),
            Event::EVENT_END => now()->addDays(2)->addHours(3),
        ]);

        EventThread::withoutEvents(fn () => $this->linkThread($event, $thread_id, $thread_id + 100));
    }

    /**
     * @return array<int, int>
     */
    private function prefixesSentToThreads(): array
    {
        return Http::recorded(fn (Request $request): bool => str_contains($request->url(), '/api/threads/'))
            ->map(fn (array $pair): int => (int) $pair[0]['prefix_id'])
            ->values()
            ->all();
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
        $this->fakeForum();
        $this->upcomingThread(101);

        SyncForumThreadPrefixes::call();
        config(['plugins.xenforo.prefixes.open' => 5]);
        SyncForumThreadPrefixes::call();
        SyncForumThreadPrefixes::call();

        $this->assertSame([21, 5], $this->prefixesSentToThreads());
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
        $this->fakeForum(makes_prefixes: false);

        $this->artisan('xenforo:sync-thread-prefixes')
            ->expectsOutputToContain('The forum add-on gave no thread prefixes')
            ->assertFailed();
    }

    public function test_a_forum_error_fails_the_sync_so_it_is_retried(): void
    {
        Log::spy();
        Http::fake([
            'https://xf.test/api/trooper-api/version' => Http::response(['thread_prefixes' => true]),
            'https://xf.test/api/trooper-api/thread-prefixes' => Http::response(['message' => 'error'], 500),
        ]);

        $this->artisan('xenforo:sync-thread-prefixes')
            ->expectsOutputToContain('HTTP 500')
            ->assertFailed();

        $this->expectException(RuntimeException::class);
        (new SyncForumThreadPrefixesJob)->handle();
    }

    public function test_an_unreachable_forum_fails_the_sync(): void
    {
        Http::fake(['https://xf.test/*' => Http::response(null, 503)]);

        $this->expectException(RuntimeException::class);

        SyncForumThreadPrefixes::call();
    }

    public function test_the_sync_job_retries_and_logs_when_it_gives_up(): void
    {
        Log::spy();
        $job = new SyncForumThreadPrefixesJob;

        $job->failed(new RuntimeException('down'));

        $this->assertSame(3, $job->tries);
        $this->assertSame([60, 300], $job->backoff());
        Log::shouldHaveReceived('error')->once();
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
        $this->fakeForum();
        $this->upcomingThread(101);

        SyncForumThreadPrefixes::call();
        config(['plugins.xenforo.use_prefixes' => false]);
        SyncForumThreadPrefixes::call();
        config(['plugins.xenforo.use_prefixes' => true]);
        SyncForumThreadPrefixes::call();

        $this->assertSame([21, 21], $this->prefixesSentToThreads());
    }

    public function test_a_failed_thread_update_is_not_marked_applied_and_is_tried_again(): void
    {
        Log::spy();
        $this->fakeForum(thread_status: 500);
        $this->upcomingThread(101);

        try
        {
            SyncForumThreadPrefixes::call();
            $this->fail('The relabel should have failed.');
        }
        catch (RuntimeException $e)
        {
            $this->assertStringContainsString('could not be relabelled', $e->getMessage());
        }

        $this->assertNull(Cache::get(ForumThreadPrefix::cacheKey(ForumThreadPrefix::APPLIED_CACHE)));
        Log::shouldHaveReceived('warning')->withArgs(
            fn (string $message, array $context): bool => $context === ['thread_id' => 101, 'status' => 500]
        );

        Queue::fake();
        SyncForumThreadPrefixes::call();
        Queue::assertPushed(UpdateEventThreadPrefixesJob::class, 1);
    }

    public function test_a_thread_deleted_on_the_forum_does_not_fail_the_relabel(): void
    {
        $this->fakeForum(thread_status: 404);
        $this->upcomingThread(101);

        SyncForumThreadPrefixes::call();

        $this->assertSame(
            ForumThreadPrefix::ids(),
            Cache::get(ForumThreadPrefix::cacheKey(ForumThreadPrefix::APPLIED_CACHE)),
        );
    }

    public function test_forum_and_prefix_changes_together_relabel_once(): void
    {
        Queue::fake();
        $this->fakeForum();

        SyncForumThreadPrefixes::call(relabel: true);
        config(['plugins.xenforo.prefixes.open' => 5]);
        SyncForumThreadPrefixes::call();

        Queue::assertPushed(UpdateEventThreadPrefixesJob::class, 1);
    }

    public function test_clearing_the_cache_keeps_the_forums_prefixes(): void
    {
        Queue::fake();
        $this->fakeForum();
        SyncForumThreadPrefixes::call();

        $this->artisan('cache:clear');

        $this->assertSame(self::PREFIXES, ForumThreadPrefix::ids());
    }

    public function test_a_prefix_the_forum_did_not_take_is_logged_without_failing_the_relabel(): void
    {
        Log::spy();
        $this->fakeForum(thread_body: ['success' => true, 'thread' => ['thread_id' => 101, 'prefix_id' => 0]]);
        $this->upcomingThread(101);

        SyncForumThreadPrefixes::call();

        Log::shouldHaveReceived('warning')->withArgs(
            fn (string $message, array $context): bool => $context === ['thread_id' => 101, 'prefix_id' => 0]
        );
        $this->assertSame(
            ForumThreadPrefix::ids(),
            Cache::get(ForumThreadPrefix::cacheKey(ForumThreadPrefix::APPLIED_CACHE)),
        );
    }

    public function test_a_failed_forced_relabel_forgets_the_applied_prefixes(): void
    {
        Log::spy();
        Http::fake([
            'https://xf.test/api/trooper-api/version' => Http::response(['thread_prefixes' => true]),
            'https://xf.test/api/trooper-api/thread-prefixes' => Http::response(['prefixes' => self::PREFIXES]),
            'https://xf.test/api/threads/*' => Http::sequence()->push(['success' => true])->push(null, 500),
        ]);
        $this->upcomingThread(101);
        SyncForumThreadPrefixes::call();
        $this->assertNotNull(Cache::get(ForumThreadPrefix::cacheKey(ForumThreadPrefix::APPLIED_CACHE)));

        try
        {
            SyncForumThreadPrefixes::call(relabel: true);
            $this->fail('The relabel should have failed.');
        }
        catch (RuntimeException)
        {
        }

        $this->assertNull(Cache::get(ForumThreadPrefix::cacheKey(ForumThreadPrefix::APPLIED_CACHE)));
    }

    public function test_an_add_on_without_the_version_endpoint_is_too_old_not_unreachable(): void
    {
        Http::fake(['https://xf.test/api/trooper-api/version' => Http::response(['message' => 'not found'], 404)]);

        $this->assertSame(ThreadPrefixSyncOutcome::ADDON_TOO_OLD, SyncForumThreadPrefixes::call());
    }

    public function test_saving_an_event_forum_while_the_forum_is_down_does_not_break_the_save(): void
    {
        Log::spy();
        Http::fake(['https://xf.test/*' => Http::response(null, 503)]);
        $organization = $this->createForumOrganization();

        OrganizationForum::store($organization->id, [OrganizationForum::EVENT_FORUM_ID => 43]);

        $this->assertSame(43, (int) OrganizationForum::query()
            ->where(OrganizationForum::ORGANIZATION_ID, $organization->id)
            ->value(OrganizationForum::EVENT_FORUM_ID));
        Log::shouldHaveReceived('error');
    }

    public function test_a_forced_relabel_whose_sync_fails_still_relabels_next_time(): void
    {
        Log::spy();
        Http::fake([
            'https://xf.test/api/trooper-api/version' => Http::sequence()
                ->push(['thread_prefixes' => true])
                ->push(null, 503),
            'https://xf.test/api/trooper-api/thread-prefixes' => Http::response(['prefixes' => self::PREFIXES]),
            'https://xf.test/api/threads/*' => Http::response(['success' => true]),
        ]);
        $this->upcomingThread(101);
        SyncForumThreadPrefixes::call();
        $this->assertNotNull(Cache::get(ForumThreadPrefix::cacheKey(ForumThreadPrefix::APPLIED_CACHE)));

        try
        {
            SyncForumThreadPrefixes::call(relabel: true);
            $this->fail('The sync should have failed.');
        }
        catch (RuntimeException)
        {
        }

        $this->assertNull(Cache::get(ForumThreadPrefix::cacheKey(ForumThreadPrefix::APPLIED_CACHE)));
    }

    public function test_a_failed_write_of_the_forums_prefixes_fails_the_sync_so_it_is_retried(): void
    {
        $this->fakeForum();
        $disk = Storage::disk('local');
        Storage::shouldReceive('disk')->with('local')->andReturn(new class($disk) {
            public function __construct(private readonly mixed $disk) {}

            public function put(string $path, string $contents): bool
            {
                return false;
            }

            public function __call(string $method, array $arguments): mixed
            {
                return $this->disk->{$method}(...$arguments);
            }
        });

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Could not save the forum thread prefixes');

        (new SyncForumThreadPrefixesJob)->handle();
    }

    public function test_another_forum_does_not_reuse_the_first_forums_prefixes(): void
    {
        Queue::fake();
        $this->fakeForum();
        SyncForumThreadPrefixes::call();
        $this->assertSame(self::PREFIXES, ForumThreadPrefix::ids());

        config(['plugins.xenforo.base_url' => 'https://other-forum.test']);

        $this->assertSame(['open' => 0, 'full' => 0, 'cancelled' => 0, 'completed' => 0], ForumThreadPrefix::ids());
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
        ForumThreadPrefix::rememberForumPrefixes(self::PREFIXES);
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
