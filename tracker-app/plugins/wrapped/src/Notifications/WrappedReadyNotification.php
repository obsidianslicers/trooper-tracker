<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Wrapped\Notifications;

use App\Enums\AdministrativeNotifications;
use App\Enums\TrooperNotifications;
use App\Models\Trooper;
use App\Notifications\BaseNotification;
use TroopTracker\Plugins\Wrapped\Mail\WrappedReadyMail;

/**
 * Once a year: the trooper's Wrapped is ready to watch.
 */
class WrappedReadyNotification extends BaseNotification
{
    public const CATEGORY = 'wrapped_ready';

    protected AdministrativeNotifications|TrooperNotifications|string|null $notification_category =
        self::CATEGORY;

    public function __construct(
        public readonly int $year,
        public readonly int $troops,
    ) {}

    public function toMail(Trooper $notifiable): WrappedReadyMail
    {
        return (new WrappedReadyMail($this->year, $this->troops))->to($notifiable->email);
    }

    /**
     * @return array<string, string>
     */
    public function toArray(Trooper $notifiable): array
    {
        return [
            'title' => __(
                'wrapped::notifications.Your :year Wrapped is ready',
                ['year' => $this->year],
            ),
            'body' => trans_choice(
                'wrapped::notifications.You suited up for :count troop this year. Relive it, one slide at a time.|You suited up for :count troops this year. Relive them, one slide at a time.',
                $this->troops,
                ['count' => format_number($this->troops)],
            ),
            'url' => '/plugins/wrapped/'.$this->year,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function toFcm(Trooper $notifiable): array
    {
        return $this->toArray($notifiable);
    }
}
