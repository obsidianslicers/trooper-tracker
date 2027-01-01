<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Tests;

use App\Enums\EventGuestStatus;
use App\Models\Event;
use App\Models\EventGuest;
use App\Models\EventShift;
use App\Models\Organization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;
use TroopTracker\Plugins\Xenforo\Jobs\UpdateEventThreadJob;
use TroopTracker\Plugins\Xenforo\Services\XenforoService;

class EventGuestThreadObserverTest extends TestCase
{
    use RefreshDatabase;
    use UsesXenforoPlugin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enableXenforo();
    }

    public function test_created_queues_forum_thread_sync(): void
    {
        Queue::fake();
        $this->configureXenforo();

        $event = $this->createForumEvent();

        EventGuest::factory()->forEventShift(EventShift::factory()->forEvent($event)->create())->create();

        $this->assertThreadSyncQueued($event);
    }

    public function test_updated_queues_forum_thread_sync_when_status_or_name_changes(): void
    {
        Queue::fake();
        $this->configureXenforo();

        $event = $this->createForumEvent();
        $event_guest = EventGuest::factory()
            ->forEventShift(EventShift::factory()->forEvent($event)->create())
            ->asGoing()
            ->create();

        Queue::fake();
        $event_guest->status = EventGuestStatus::CANCELLED;
        $event_guest->save();
        $this->assertThreadSyncQueued($event);

        Queue::fake();
        $event_guest->name = 'Leia Organa';
        $event_guest->save();
        $this->assertThreadSyncQueued($event);
    }

    public function test_updated_skips_thread_sync_when_nothing_shown_changes(): void
    {
        Queue::fake();
        $this->configureXenforo();

        $event = $this->createForumEvent();
        $event_guest = EventGuest::factory()
            ->forEventShift(EventShift::factory()->forEvent($event)->create())
            ->create();

        Queue::fake();
        $event_guest->signed_up_at = now()->subDay();
        $event_guest->save();

        Queue::assertNotPushed(UpdateEventThreadJob::class);
    }

    public function test_deleted_queues_forum_thread_sync(): void
    {
        Queue::fake();
        $this->configureXenforo();

        $event = $this->createForumEvent();
        $event_guest = EventGuest::factory()
            ->forEventShift(EventShift::factory()->forEvent($event)->create())
            ->create();

        Queue::fake();
        $event_guest->delete();

        $this->assertThreadSyncQueued($event);
    }

    public function test_created_skips_thread_sync_when_xenforo_is_not_configured(): void
    {
        Queue::fake();

        config([
            'plugins.xenforo.base_url' => null,
            'plugins.xenforo.api_key' => null,
        ]);

        $event = $this->createForumEvent();

        EventGuest::factory()->forEventShift(EventShift::factory()->forEvent($event)->create())->create();

        Queue::assertNothingPushed();
    }

    public function test_created_leaves_the_post_alone_when_the_forum_shows_the_live_event_box(): void
    {
        Queue::fake();
        $this->configureXenforo();
        $this->partialMock(XenforoService::class, fn ($mock) => $mock
            ->shouldReceive('forum_shows_live_event_box')->andReturn(true));

        $event = $this->createForumEvent();

        EventGuest::factory()->forEventShift(EventShift::factory()->forEvent($event)->create())->create();

        Queue::assertNotPushed(UpdateEventThreadJob::class);
    }

    private function assertThreadSyncQueued(Event $event): void
    {
        Queue::assertPushed(
            UpdateEventThreadJob::class,
            fn (UpdateEventThreadJob $job): bool => $job->uniqueId()
                === 'forum-thread-sync:event:'.$event->id,
        );
    }

    private function configureXenforo(): void
    {
        config([
            'plugins.xenforo.base_url' => 'https://xf.test',
            'plugins.xenforo.api_key' => 'test-key',
        ]);
    }

    private function createForumEvent(): Event
    {
        return $this->linkThread(Event::factory()
            ->withOrganization(Organization::factory()->create())
            ->create(), 321, 654);
    }
}
