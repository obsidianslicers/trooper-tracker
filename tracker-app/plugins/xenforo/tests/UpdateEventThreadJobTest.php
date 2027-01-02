<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Tests;

use App\Models\Event;
use App\Models\Organization;
use App\Models\Trooper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;
use TroopTracker\Plugins\Xenforo\Jobs\UpdateEventThreadJob;
use TroopTracker\Plugins\Xenforo\Models\EventThread;
use TroopTracker\Plugins\Xenforo\Services\ForumThreadMessageService;
use TroopTracker\Plugins\Xenforo\Services\XenforoService;

class UpdateEventThreadJobTest extends TestCase
{
    use RefreshDatabase;
    use UsesXenforoPlugin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enableXenforo();
    }

    public function test_serialization_preserves_target_event_id(): void
    {
        $subject = new UpdateEventThreadJob(11698);

        $restored = unserialize(serialize($subject));

        $this->assertSame('forum-thread-sync:event:11698', $restored->uniqueId());
    }

    public function test_handle_updates_only_the_targeted_event_for_single_event_sync(): void
    {
        $organization = Organization::factory()->create();
        $creator = Trooper::factory()->create();

        $target_event = $this->linkThread(Event::factory()
            ->withOrganization($organization)
            ->withCreatedByTrooper($creator)
            ->create([Event::EVENT_END => now()->subHours(6)]), 123, 456);

        $this->linkThread(Event::factory()
            ->withOrganization($organization)
            ->withCreatedByTrooper($creator)
            ->create(), 789, 987);

        $forumThreadMessageService = Mockery::mock(ForumThreadMessageService::class);
        $forumThreadMessageService->shouldReceive('buildThreadMessage')
            ->once()
            ->with(Mockery::on(fn (Event $event): bool => $event->is($target_event)), false)
            ->andReturn('updated forum message');

        $xenforo = Mockery::mock(XenforoService::class);
        $xenforo->shouldReceive('resolve_user_id_for_trooper')
            ->once()
            ->with($creator->id)
            ->andReturn(42);
        $xenforo->shouldReceive('update_thread')
            ->once()
            ->with(123, $target_event->event_start->format('Y/m/d D').' - '.$target_event->name, null);
        $xenforo->shouldReceive('update_post')
            ->once()
            ->with(456, 'updated forum message', 42, true)
            ->andReturn(['status' => 200]);

        config([
            'plugins.xenforo.base_url' => 'https://xf.test',
            'plugins.xenforo.api_key' => 'test-key',
        ]);

        $subject = new UpdateEventThreadJob($target_event->id);

        $subject->handle($xenforo, $forumThreadMessageService);
    }

    public function test_handle_keeps_a_dated_title_in_step_with_the_event_date(): void
    {
        config([
            'plugins.xenforo.base_url' => 'https://xf.test',
            'plugins.xenforo.api_key' => 'test-key',
        ]);

        //  the title is rebuilt from the event as it is now, so a moved date reaches the forum
        $event = $this->linkThread(Event::factory()->create([
            Event::NAME => 'Hospital Visit',
            Event::EVENT_START => '2027-03-21 10:00:00',
            Event::EVENT_END => '2027-03-21 12:00:00',
        ]), 123, 456);

        $messages = Mockery::mock(ForumThreadMessageService::class);
        $messages->shouldReceive('buildThreadMessage')->andReturn('updated forum message');

        $xenforo = Mockery::mock(XenforoService::class);
        $xenforo->shouldReceive('resolve_user_id_for_trooper')->andReturn(null);
        $xenforo->shouldReceive('update_thread')->once()->with(123, '2027/03/21 Sun - Hospital Visit', null);
        $xenforo->shouldReceive('update_post')->once()->andReturn(['status' => 200]);

        (new UpdateEventThreadJob($event->id))->handle($xenforo, $messages);
    }

    public function test_handle_writes_a_live_box_post_silently_and_only_when_its_text_changes(): void
    {
        config(['plugins.xenforo.base_url' => 'https://xf.test', 'plugins.xenforo.api_key' => 'test-key']);
        $event = $this->linkThread(Event::factory()->create(), 123, 456, has_live_box: true);

        $messages = Mockery::mock(ForumThreadMessageService::class);
        $messages->shouldReceive('buildThreadMessage')->with(Mockery::type(Event::class), true)->andReturn('fallback');

        $xenforo = Mockery::mock(XenforoService::class);
        $xenforo->shouldReceive('resolve_user_id_for_trooper')->andReturn(null);
        $xenforo->shouldReceive('update_thread')->twice();
        $xenforo->shouldReceive('update_post')->once()->with(456, 'fallback', null, true)->andReturn(['status' => 200]);

        (new UpdateEventThreadJob($event->id))->handle($xenforo, $messages);
        (new UpdateEventThreadJob($event->id))->handle($xenforo, $messages);

        $this->assertSame(EventThread::hashPost('fallback'), EventThread::forEvent($event->id)->post_hash);
    }

    public function test_handle_does_nothing_when_xenforo_is_not_configured(): void
    {
        config(['plugins.xenforo.base_url' => null, 'plugins.xenforo.api_key' => null]);
        $event = $this->linkThread(Event::factory()->create(), 123, 456);

        $xenforo = Mockery::mock(XenforoService::class);
        $xenforo->shouldNotReceive('update_thread', 'update_post');

        (new UpdateEventThreadJob($event->id))->handle($xenforo, Mockery::mock(ForumThreadMessageService::class));
    }

    public function test_handle_skips_an_event_whose_thread_has_no_first_post(): void
    {
        $event = $this->linkThread(Event::factory()->create(), 123);
        config(['plugins.xenforo.base_url' => 'https://xf.test', 'plugins.xenforo.api_key' => 'test-key']);

        $xenforo = Mockery::mock(XenforoService::class);
        $xenforo->shouldNotReceive('update_thread', 'update_post');

        (new UpdateEventThreadJob($event->id))->handle($xenforo, Mockery::mock(ForumThreadMessageService::class));
    }

    public function test_full_sync_updates_only_unfinished_events_with_a_managed_thread(): void
    {
        $upcoming = fn (): Event => Event::factory()->create([
            Event::EVENT_START => now()->addDay(),
            Event::EVENT_END => now()->addDay()->addHours(2),
        ]);
        $this->linkThread($upcoming(), 100, 200);
        $this->linkThread($upcoming(), 101, 201, should_create_thread: false);
        $this->linkThread($upcoming(), 102);
        $this->linkThread(Event::factory()->create([
            Event::EVENT_START => now()->subDay(),
            Event::EVENT_END => now()->subDay()->addHours(2),
        ]), 103, 203);
        config(['plugins.xenforo.base_url' => 'https://xf.test', 'plugins.xenforo.api_key' => 'test-key']);

        $messages = Mockery::mock(ForumThreadMessageService::class);
        $messages->shouldReceive('buildThreadMessage')->once()->andReturn('message');

        $xenforo = Mockery::mock(XenforoService::class);
        $xenforo->shouldReceive('resolve_user_id_for_trooper')->andReturn(null);
        $xenforo->shouldReceive('update_thread')->once()->with(100, Mockery::type('string'), null);
        $xenforo->shouldReceive('update_post')->once()->with(200, 'message', null, true)->andReturn(['status' => 200]);

        $subject = new UpdateEventThreadJob;

        $this->assertSame('forum-thread-sync:all', $subject->uniqueId());
        $subject->handle($xenforo, $messages);
    }
}
