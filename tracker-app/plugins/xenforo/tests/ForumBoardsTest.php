<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Tests;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\Trooper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use TroopTracker\Plugins\Xenforo\Enums\StrayThreadReason;
use TroopTracker\Plugins\Xenforo\Http\Controllers\Admin\ArchiveForumThreadsController;
use TroopTracker\Plugins\Xenforo\Http\Controllers\Admin\ShowForumBoardsController;
use TroopTracker\Plugins\Xenforo\Messages\Queries\GetStrayForumThreads;
use TroopTracker\Plugins\Xenforo\Models\OrganizationForum;

/**
 * @see ShowForumBoardsController
 * @see ArchiveForumThreadsController
 * @see GetStrayForumThreads
 */
class ForumBoardsTest extends TestCase
{
    use RefreshDatabase;
    use UsesXenforoPlugin;

    private Event $open_event;

    private Event $closed_event;

    private Event $cancelled_event;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enableXenforo();
        config([
            'plugins.xenforo.base_url' => 'https://forums.example.com',
            'plugins.xenforo.api_key' => 'abc',
        ]);

        $organization = $this->createForumOrganization([
            'name' => 'Florida Garrison',
            OrganizationForum::EVENT_FORUM_ID => 42,
            OrganizationForum::ARCHIVE_FORUM_ID => 77,
        ]);

        $this->open_event = $this->linkThread(Event::factory()->withOrganization($organization)
            ->create([Event::STATUS => EventStatus::OPEN]), 1, 11);
        $this->closed_event = $this->linkThread(Event::factory()->withOrganization($organization)->asClosed()
            ->create([Event::NAME => 'Hospital Visit']), 2, 21);
        $this->cancelled_event = $this->linkThread(Event::factory()->withOrganization($organization)->asCancelled()
            ->create(), 3, 31);

        Http::fake([
            'https://forums.example.com/api/forums/42/threads*' => Http::response([
                'threads' => [
                    $this->thread(1, 'Open event'),
                    $this->thread(2, 'Closed event'),
                    $this->thread(3, 'Cancelled event'),
                    $this->thread(4, 'Posted by hand'),
                    ['sticky' => true] + $this->thread(5, 'Read me first'),
                ],
                'pagination' => ['current_page' => 1, 'last_page' => 1],
            ]),
            'https://forums.example.com/api/threads/*/move' => Http::response(['success' => true]),
        ]);
    }

    public function test_stray_threads_are_the_unlinked_closed_and_cancelled_ones(): void
    {
        $result = GetStrayForumThreads::call(event_forum_id: 42);

        $this->assertSame(
            [
                2 => StrayThreadReason::CLOSED,
                3 => StrayThreadReason::CANCELLED,
                4 => StrayThreadReason::NOT_LINKED,
            ],
            array_column($result, 'reason', 'thread_id'),
        );
    }

    public function test_page_lists_the_threads_to_move_for_staff_officers(): void
    {
        $trooper = Trooper::factory()->asStaffOfficer()->withVerifiedEmail()->create();

        $response = $this->actingAs($trooper)->get(route('plugins.xenforo.admin.forum-boards.index'));

        $response->assertOk();
        $response->assertSeeText('Used by Florida Garrison.');
        $response->assertSeeText('Closed event');
        $response->assertSeeText('Hospital Visit');
        $response->assertSeeText('Posted by hand');
        $response->assertSeeText('Not linked to an event');
        $response->assertDontSeeText('Open event');
        $response->assertDontSeeText('Read me first');
    }

    public function test_page_is_for_administrators_only(): void
    {
        $trooper = Trooper::factory()->asModerator()->withVerifiedEmail()->create();

        $this->actingAs($trooper)
            ->get(route('plugins.xenforo.admin.forum-boards.index'))
            ->assertForbidden();
    }

    public function test_archive_moves_the_checked_threads_to_the_forums_archive(): void
    {
        $trooper = Trooper::factory()->asStaffOfficer()->withVerifiedEmail()->create();

        $response = $this->actingAs($trooper)->post(route('plugins.xenforo.admin.forum-boards.archive'), [
            'event_forum_id' => 42,
            'thread_ids' => [2, 4],
        ]);

        $response->assertRedirect(route('plugins.xenforo.admin.forum-boards.index'));
        $response->assertSessionHas('success', 'Moved 2 threads to the archive.');
        Http::assertSent(fn ($request): bool => $request->url() === 'https://forums.example.com/api/threads/2/move'
            && $request['target_node_id'] === 77);
        Http::assertSent(fn ($request): bool => $request->url() === 'https://forums.example.com/api/threads/4/move');
        Http::assertNotSent(fn ($request): bool => $request->url() === 'https://forums.example.com/api/threads/3/move');
    }

    public function test_archive_never_moves_the_thread_of_an_open_event(): void
    {
        $trooper = Trooper::factory()->asStaffOfficer()->withVerifiedEmail()->create();

        $response = $this->actingAs($trooper)->post(route('plugins.xenforo.admin.forum-boards.archive'), [
            'event_forum_id' => 42,
            'thread_ids' => [1],
        ]);

        $response->assertSessionHas('danger', '1 thread could not be moved.');
        Http::assertNotSent(fn ($request): bool => str_ends_with($request->url(), '/move'));
    }

    public function test_command_staff_dashboard_links_to_the_page(): void
    {
        $trooper = Trooper::factory()->asStaffOfficer()->withVerifiedEmail()->create();

        $response = $this->actingAs($trooper)->get(route('admin.dashboard'));

        $response->assertInertia(fn ($page) => $page->where(
            'plugin_cards',
            fn (string $html): bool => str_contains($html, route('plugins.xenforo.admin.forum-boards.index')),
        ));
    }

    /**
     * @return array<string, mixed>
     */
    private function thread(int $thread_id, string $title): array
    {
        return [
            'thread_id' => $thread_id,
            'title' => $title,
            'post_date' => 1767225600,
            'last_post_date' => 1767225600,
            'view_url' => 'https://forums.example.com/threads/'.$thread_id.'/',
            'sticky' => false,
        ];
    }
}
