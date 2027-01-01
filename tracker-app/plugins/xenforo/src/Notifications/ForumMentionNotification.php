<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Notifications;

use App\Enums\AdministrativeNotifications;
use App\Enums\TrooperNotifications;
use App\Models\Trooper;
use App\Notifications\BaseNotification;

/**
 * The forum alerts a mention itself, so this adds what the forum can't: a push to the phone app,
 * and the tracker's bell when the bell doesn't already list forum alerts. No email: the forum
 * has its own email settings.
 */
class ForumMentionNotification extends BaseNotification
{
    public const CATEGORY = 'forum_mention';

    protected AdministrativeNotifications|TrooperNotifications|string|null $notification_category =
        self::CATEGORY;

    public function __construct(
        private readonly int $post_id,
        private readonly string $username,
    ) {}

    public function via(Trooper $notifiable): array
    {
        return array_values(array_filter(
            parent::via($notifiable),
            fn (string $channel): bool => $channel !== 'mail'
                && !($channel === 'database' && config('plugins.xenforo.bell_alerts')),
        ));
    }

    public function toArray(Trooper $notifiable): array
    {
        return [
            'title' => __('xenforo::notifications.Mentioned on the forum'),
            'body' => __('xenforo::notifications.:name mentioned you in a forum post.', [
                'name' => $this->username,
            ]),
            'url' => rtrim((string) config('plugins.xenforo.base_url'), '/').'/posts/'.$this->post_id.'/',
        ];
    }

    public function toFcm(Trooper $notifiable): array
    {
        return $this->toArray($notifiable);
    }
}
