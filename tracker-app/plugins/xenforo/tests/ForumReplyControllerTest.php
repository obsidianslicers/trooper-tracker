<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Tests;

use App\Models\Event;
use App\Models\Organization;
use App\Models\Trooper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Mockery\MockInterface;
use Tests\TestCase;
use TroopTracker\Plugins\Xenforo\Http\Controllers\ForumReplyController;
use TroopTracker\Plugins\Xenforo\Jobs\SendForumPostCommandStaffNotificationsJob;
use TroopTracker\Plugins\Xenforo\Services\XenforoService;

/**
 * @see ForumReplyController
 */
class ForumReplyControllerTest extends TestCase
{
    use RefreshDatabase;
    use UsesXenforoPlugin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enableXenforo();
    }

    private function configureXenforo(): void
    {
        config([
            'plugins.xenforo.base_url' => 'https://forums.example.com',
            'plugins.xenforo.api_key' => 'test-api-key',
        ]);
    }

    private function mockXenforoSuccess(Trooper $trooper, int $thread_id): void
    {
        $this->mock(XenforoService::class, function (MockInterface $mock) use ($trooper): void
        {
            $mock->shouldReceive('resolve_user_id_for_trooper')
                ->once()
                ->with($trooper->id)
                ->andReturn(99);

            $mock->shouldReceive('create_post')
                ->once()
                ->andReturn(['status' => 200]);
        });
    }

    public function test_invoke_dispatches_job_when_notify_command_staff_is_checked(): void
    {
        Queue::fake();
        $this->configureXenforo();

        $organization = Organization::factory()->create();
        $trooper = Trooper::factory()->asActive()->withVerifiedEmail()->create();
        $event = $this->linkThread(Event::factory()->withOrganization($organization)->create(), 42);

        $this->mockXenforoSuccess($trooper, 42);

        $this->actingAs($trooper)->post(route('events.forum-reply', compact('event')), [
            'message' => 'Help needed from command staff!',
            'notify_command_staff' => 1,
        ]);

        Queue::assertPushed(SendForumPostCommandStaffNotificationsJob::class);
    }

    public function test_invoke_goes_back_to_the_event_page_saying_the_reply_was_posted(): void
    {
        Queue::fake();
        $this->configureXenforo();

        $trooper = Trooper::factory()->asActive()->withVerifiedEmail()->create();
        $event = $this->linkThread(Event::factory()->create(), 42);

        $this->mockXenforoSuccess($trooper, 42);

        $response = $this->actingAs($trooper)->post(route('events.forum-reply', compact('event')), [
            'message' => 'See you there!',
        ]);

        $response->assertRedirect(route('events.display', ['event' => $event]).'#forum-comments');
        $response->assertSessionHas('success', 'Reply posted!');
    }

    public function test_invoke_does_not_dispatch_job_when_checkbox_is_absent(): void
    {
        Queue::fake();
        $this->configureXenforo();

        $organization = Organization::factory()->create();
        $trooper = Trooper::factory()->asActive()->withVerifiedEmail()->create();
        $event = $this->linkThread(Event::factory()->withOrganization($organization)->create(), 42);

        $this->mockXenforoSuccess($trooper, 42);

        $this->actingAs($trooper)->post(route('events.forum-reply', compact('event')), [
            'message' => 'Just a regular reply.',
        ]);

        Queue::assertNotPushed(SendForumPostCommandStaffNotificationsJob::class);
    }

    public function test_invoke_does_not_dispatch_job_when_xenforo_post_fails(): void
    {
        Queue::fake();
        $this->configureXenforo();

        $organization = Organization::factory()->create();
        $trooper = Trooper::factory()->asActive()->withVerifiedEmail()->create();
        $event = $this->linkThread(Event::factory()->withOrganization($organization)->create(), 42);

        $this->mock(XenforoService::class, function (MockInterface $mock): void
        {
            $mock->shouldReceive('resolve_user_id_for_trooper')->once()->andReturn(99);
            $mock->shouldReceive('create_post')->once()->andReturn(['status' => 500]);
        });

        $this->actingAs($trooper)->post(route('events.forum-reply', compact('event')), [
            'message' => 'Help needed!',
            'notify_command_staff' => 1,
        ]);

        Queue::assertNotPushed(SendForumPostCommandStaffNotificationsJob::class);
    }

    public function test_invoke_refuses_a_trooper_without_a_linked_forum_account(): void
    {
        Queue::fake();
        $this->configureXenforo();

        $trooper = Trooper::factory()->asActive()->withVerifiedEmail()->create();
        $event = $this->linkThread(Event::factory()->create(), 42);

        $this->mock(XenforoService::class, function (MockInterface $mock) use ($trooper): void
        {
            $mock->shouldReceive('resolve_user_id_for_trooper')->once()->with($trooper->id)->andReturn(null);
            $mock->shouldNotReceive('create_post');
        });

        $response = $this->actingAs($trooper)->post(route('events.forum-reply', compact('event')), [
            'message' => 'Posting without a forum account',
            'notify_command_staff' => 1,
        ]);

        $response->assertRedirect(route('account.xenforo.index'));
        $response->assertSessionHas('danger', 'Link your forum account to reply.');
        Queue::assertNotPushed(SendForumPostCommandStaffNotificationsJob::class);
    }

    public function test_invoke_aborts_when_xenforo_is_not_configured(): void
    {
        $trooper = Trooper::factory()->asActive()->withVerifiedEmail()->create();
        $event = $this->linkThread(Event::factory()->create(), 42);

        $response = $this->actingAs($trooper)->post(route('events.forum-reply', compact('event')), [
            'message' => 'Hello!',
        ]);

        $response->assertStatus(422);
    }

    public function test_invoke_aborts_when_event_has_no_thread_id(): void
    {
        $this->configureXenforo();

        $trooper = Trooper::factory()->asActive()->withVerifiedEmail()->create();
        $event = $this->linkThread(Event::factory()->create(), null);

        $response = $this->actingAs($trooper)->post(route('events.forum-reply', compact('event')), [
            'message' => 'Hello!',
        ]);

        $response->assertStatus(422);
    }

    public function test_invoke_requires_authentication(): void
    {
        $event = Event::factory()->create();

        $response = $this->post(route('events.forum-reply', compact('event')), [
            'message' => 'Hello!',
        ]);

        $response->assertRedirect(route('auth.login'));
    }
}
