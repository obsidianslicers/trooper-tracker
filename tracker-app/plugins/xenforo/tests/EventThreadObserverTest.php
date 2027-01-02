<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Tests;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\Organization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use TroopTracker\Plugins\Xenforo\Jobs\DeleteEventThreadJob;
use TroopTracker\Plugins\Xenforo\Jobs\UpdateEventThreadJob;
use TroopTracker\Plugins\Xenforo\Observers\EventThreadObserver;
use TroopTracker\Plugins\Xenforo\Services\XenforoService;

class EventThreadObserverTest extends TestCase
{
    use RefreshDatabase;
    use UsesXenforoPlugin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enableXenforo();
        Storage::fake('local');
        config(['plugins.xenforo.use_prefixes' => true]);
    }

    public function test_updated_queues_forum_thread_sync_when_thread_visible_fields_change(): void
    {
        Queue::fake();

        config([
            'plugins.xenforo.base_url' => 'https://xf.test',
            'plugins.xenforo.api_key' => 'test-key',
        ]);

        $organization = Organization::factory()->create();
        $event = $this->linkThread(Event::factory()
            ->withOrganization($organization)
            ->create(), 321, 654);

        $event->name = 'Updated Event Name';
        $event->save();

        Queue::assertPushed(
            UpdateEventThreadJob::class,
            fn (UpdateEventThreadJob $job): bool => $job->uniqueId()
                === 'forum-thread-sync:event:'.$event->id,
        );
    }

    public function test_a_status_change_syncs_the_thread_only_when_thread_prefixes_are_set(): void
    {
        Queue::fake();
        config([
            'plugins.xenforo.base_url' => 'https://xf.test',
            'plugins.xenforo.api_key' => 'test-key',
        ]);
        $event = $this->linkThread(Event::factory()->create(), 321, 654);

        $event->update([Event::STATUS => EventStatus::CANCELLED]);
        Queue::assertNothingPushed();

        config(['plugins.xenforo.prefixes.cancelled' => 13]);
        $event->update([Event::STATUS => EventStatus::OPEN]);
        Queue::assertPushed(UpdateEventThreadJob::class);
    }

    public function test_updated_leaves_a_live_box_post_alone_for_details_the_box_shows(): void
    {
        Queue::fake();
        $this->withoutDefer();
        $this->configureForum();
        $event = $this->linkThread(Event::factory()->create(), 321, 654, has_live_box: true);
        $this->partialMock(XenforoService::class, fn ($mock) => $mock
            ->shouldReceive('forum_shows_live_event_box')->andReturn(true)
            ->shouldReceive('clear_event_box_cache')->once()->with($event->id)->andReturn(true));

        $event->update([Event::COMMENTS => 'New notes', Event::AMENITIES => 'Snacks']);

        Queue::assertNotPushed(UpdateEventThreadJob::class);
    }

    public function test_updated_syncs_a_live_box_thread_when_its_address_changes(): void
    {
        Queue::fake();
        $this->withoutDefer();
        $this->configureForum();
        $event = $this->linkThread(Event::factory()->create(), 321, 654, has_live_box: true);
        $this->partialMock(XenforoService::class, fn ($mock) => $mock
            ->shouldReceive('forum_shows_live_event_box')->andReturn(true)
            ->shouldReceive('clear_event_box_cache')->andReturn(true));

        $event->update([Event::VENUE_ADDRESS => '1 New Street']);

        Queue::assertPushed(UpdateEventThreadJob::class);
    }

    private function configureForum(): void
    {
        config([
            'plugins.xenforo.base_url' => 'https://xf.test',
            'plugins.xenforo.api_key' => 'test-key',
        ]);
    }

    public function test_updated_skips_thread_sync_when_only_thread_ids_change(): void
    {
        Queue::fake();

        $organization = Organization::factory()->create();
        $event = Event::factory()
            ->withOrganization($organization)
            ->create();

        $this->linkThread($event, 321, 654);

        Queue::assertNothingPushed();
    }

    public function test_updated_skips_thread_sync_when_xenforo_is_not_configured(): void
    {
        Queue::fake();

        config([
            'plugins.xenforo.base_url' => null,
            'plugins.xenforo.api_key' => null,
        ]);

        $organization = Organization::factory()->create();
        $event = $this->linkThread(Event::factory()
            ->withOrganization($organization)
            ->create(), 321, 654);

        $event->name = 'Updated Event Name';
        $event->save();

        Queue::assertNotPushed(UpdateEventThreadJob::class);
    }

    public function test_deleted_deletes_forum_thread_when_configured_and_thread_exists(): void
    {
        Queue::fake();

        config([
            'plugins.xenforo.base_url' => 'https://xf.test',
            'plugins.xenforo.api_key' => 'test-key',
        ]);

        $organization = Organization::factory()->create();
        $event = $this->linkThread(Event::factory()
            ->withOrganization($organization)
            ->create(), 321, 654);

        $subject = new EventThreadObserver;

        $subject->deleted($event);

        Queue::assertPushed(DeleteEventThreadJob::class);
    }
}
