<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Jobs;

use App\Models\EventWatch;
use App\Models\OauthLogin;
use App\Models\Trooper;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use TroopTracker\Plugins\Xenforo\Auth\XenforoLoginProvider;
use TroopTracker\Plugins\Xenforo\Notifications\ForumMentionNotification;

/**
 * Tells troopers with a linked forum account that a post mentions them. The poster isn't told,
 * and in an event thread neither are the event's watchers, who hear about the post anyway.
 */
class SendForumMentionNotificationsJob implements ShouldQueue
{
    use Queueable;

    /**
     * @param  list<int>  $mentioned_user_ids
     */
    public function __construct(
        private readonly int $post_id,
        private readonly string $username,
        private readonly ?int $xenforo_user_id,
        private readonly array $mentioned_user_ids,
        private readonly ?int $event_id = null,
    ) {}

    public function handle(): void
    {
        $forum_ids = array_map(
            'strval',
            array_diff($this->mentioned_user_ids, [$this->xenforo_user_id ?? 0]),
        );

        if ($forum_ids === [])
        {
            return;
        }

        $trooper_ids = OauthLogin::where(OauthLogin::PROVIDER, XenforoLoginProvider::KEY)
            ->whereIn(OauthLogin::PROVIDER_ID, $forum_ids)
            ->pluck(OauthLogin::TROOPER_ID);

        $notification = new ForumMentionNotification($this->post_id, $this->username);

        Trooper::active()
            ->whereIn(Trooper::ID, $trooper_ids)
            ->when($this->event_id !== null, fn ($query) => $query->whereDoesntHave(
                'event_watches',
                fn ($watches) => $watches->where(EventWatch::EVENT_ID, $this->event_id),
            ))
            ->each(fn (Trooper $trooper) => $trooper->notify($notification));
    }
}
