<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Tests;

use App\Models\Event;
use App\Models\EventShift;
use App\Models\EventTrooper;
use App\Models\Organization;
use App\Models\Trooper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;
use TroopTracker\Plugins\Xenforo\Jobs\UpdateEventThreadJob;
use TroopTracker\Plugins\Xenforo\Services\XenforoService;

class EventTrooperThreadObserverTest extends TestCase
{
    use RefreshDatabase;
    use UsesXenforoPlugin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enableXenforo();
    }

    public function test_created_queues_forum_thread_sync_for_event_roster_changes(): void
    {
        Queue::fake();
        $this->configureXenforo();

        $event = $this->createForumEvent();
        $event_shift = EventShift::factory()->forEvent($event)->create();

        EventTrooper::factory()
            ->forEventShift($event_shift)
            ->forTrooper(Trooper::factory()->create())
            ->create();

        Queue::assertPushed(
            UpdateEventThreadJob::class,
            fn (UpdateEventThreadJob $job): bool => $job->uniqueId()
                === 'forum-thread-sync:event:'.$event->id,
        );
    }

    public function test_updated_queues_forum_thread_sync_when_status_changes(): void
    {
        Queue::fake();
        $this->configureXenforo();

        $event = $this->createForumEvent();
        $event_shift = EventShift::factory()->forEvent($event)->create();
        $event_trooper = EventTrooper::factory()
            ->forEventShift($event_shift)
            ->forTrooper(Trooper::factory()->create())
            ->create();

        Queue::fake();

        $event_trooper->status = 'cancelled';
        $event_trooper->save();

        Queue::assertPushed(
            UpdateEventThreadJob::class,
            fn (UpdateEventThreadJob $job): bool => $job->uniqueId()
                === 'forum-thread-sync:event:'.$event->id,
        );
    }

    public function test_created_skips_thread_sync_when_xenforo_is_not_configured(): void
    {
        Queue::fake();

        config([
            'plugins.xenforo.base_url' => null,
            'plugins.xenforo.api_key' => null,
        ]);

        $event = $this->createForumEvent();
        $event_shift = EventShift::factory()->forEvent($event)->create();

        EventTrooper::factory()
            ->forEventShift($event_shift)
            ->forTrooper(Trooper::factory()->create())
            ->create();

        Queue::assertNothingPushed();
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

    public function test_created_leaves_the_post_alone_when_the_forum_shows_the_live_event_box(): void
    {
        Queue::fake();
        $this->configureXenforo();
        $this->partialMock(XenforoService::class, fn ($mock) => $mock
            ->shouldReceive('forum_shows_live_event_box')->andReturn(true));

        $event = $this->createForumEvent();
        $event_shift = EventShift::factory()->forEvent($event)->create();

        EventTrooper::factory()
            ->forEventShift($event_shift)
            ->forTrooper(Trooper::factory()->create())
            ->create();

        Queue::assertNotPushed(UpdateEventThreadJob::class);
    }

    public function test_created_still_syncs_the_thread_for_its_prefix_when_thread_prefixes_are_set(): void
    {
        Queue::fake();
        $this->configureXenforo();
        config(['plugins.xenforo.prefixes' => ['full' => 10]]);
        $this->partialMock(XenforoService::class, fn ($mock) => $mock
            ->shouldReceive('forum_shows_live_event_box')->andReturn(true));

        $event = $this->createForumEvent();
        $event_shift = EventShift::factory()->forEvent($event)->create();

        EventTrooper::factory()
            ->forEventShift($event_shift)
            ->forTrooper(Trooper::factory()->create())
            ->create();

        Queue::assertPushed(UpdateEventThreadJob::class);
    }
}
