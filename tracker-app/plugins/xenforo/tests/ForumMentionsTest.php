<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Tests;

use App\Models\Event;
use App\Models\EventWatch;
use App\Models\OauthLogin;
use App\Models\Trooper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;
use TroopTracker\Plugins\Xenforo\Auth\XenforoLoginProvider;
use TroopTracker\Plugins\Xenforo\Jobs\SendForumMentionNotificationsJob;
use TroopTracker\Plugins\Xenforo\Notifications\ForumMentionNotification;
use TroopTracker\Plugins\Xenforo\Support\ForumMentions;

/**
 * @see ForumMentions
 * @see SendForumMentionNotificationsJob
 * @see ForumMentionNotification
 */
class ForumMentionsTest extends TestCase
{
    use RefreshDatabase;
    use UsesXenforoPlugin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enableXenforo();
        config(['plugins.xenforo.base_url' => 'https://xf.test']);
    }

    private function forumTrooper(int $forum_user_id): Trooper
    {
        $trooper = Trooper::factory()->asActive()->create();
        OauthLogin::factory()->forTrooper($trooper)->create([
            OauthLogin::PROVIDER => XenforoLoginProvider::KEY,
            OauthLogin::PROVIDER_ID => (string) $forum_user_id,
        ]);

        return $trooper;
    }

    public function test_user_ids_reads_each_mentioned_forum_user_once(): void
    {
        $ids = ForumMentions::userIds('[USER=7]@Vader[/USER], [user=8]@Rex[/user] and [USER=7]@Vader[/USER]');

        $this->assertSame([7, 8], $ids);
        $this->assertSame([], ForumMentions::userIds('No one here, not even [USER]@x[/USER]'));
    }

    public function test_mentioned_troopers_are_told_but_not_the_poster_or_unlinked_members(): void
    {
        Notification::fake();
        config(['plugins.xenforo.bell_alerts' => false]);
        $vader = $this->forumTrooper(7);
        $poster = $this->forumTrooper(9);
        $unlinked = Trooper::factory()->asActive()->create();

        (new SendForumMentionNotificationsJob(300, 'Rex', 9, [7, 9, 12]))->handle();

        Notification::assertSentTo(
            $vader,
            ForumMentionNotification::class,
            fn (ForumMentionNotification $notification): bool => $notification->toArray($vader) === [
                'title' => 'Mentioned on the forum',
                'body' => 'Rex mentioned you in a forum post.',
                'url' => 'https://xf.test/posts/300/',
            ],
        );
        Notification::assertNothingSentTo($poster);
        Notification::assertNothingSentTo($unlinked);
    }

    public function test_event_watchers_are_not_told_twice_about_a_post_in_the_event_thread(): void
    {
        Notification::fake();
        config(['plugins.xenforo.bell_alerts' => false]);
        $event = Event::factory()->create();
        $watcher = $this->forumTrooper(7);
        EventWatch::factory()->forEvent($event)->forTrooper($watcher)->create();
        $other = $this->forumTrooper(8);

        (new SendForumMentionNotificationsJob(300, 'Rex', null, [7, 8], $event->id))->handle();

        Notification::assertNothingSentTo($watcher);
        Notification::assertSentTo($other, ForumMentionNotification::class);
    }

    public function test_a_mention_goes_to_the_phone_and_the_bell_but_never_email(): void
    {
        $trooper = $this->forumTrooper(7);
        $trooper->push_notifications_enabled = true;
        $notification = new ForumMentionNotification(300, 'Rex');
        config(['plugins.xenforo.bell_alerts' => false]);

        $this->assertNotContains('mail', $notification->via($trooper));
        $this->assertContains('database', $notification->via($trooper));

        config(['plugins.xenforo.bell_alerts' => true]);

        $this->assertNotContains('database', $notification->via($trooper));
    }
}
