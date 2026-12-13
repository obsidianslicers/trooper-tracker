<?php

declare(strict_types=1);

namespace App\Notifications\Admin;

use App\Enums\AdministrativeNotifications;
use App\Enums\TrooperNotifications;
use App\Mail\Admin\Troopers\TroopVerificationRequested;
use App\Models\EventTrooper;
use App\Models\Trooper;
use App\Notifications\BaseNotification;

/**
 * Tells an officer that a flagged trooper's troop is waiting for them to verify it.
 */
class TroopVerificationRequestedNotification extends BaseNotification implements AwaitsDecision
{
    protected AdministrativeNotifications|TrooperNotifications|string|null $notification_category =
        AdministrativeNotifications::TROOP_VERIFICATIONS;

    public const EVENT_TROOPER_ID = 'event_trooper_id';

    /**
     * @param  array<int, string>  $club_names
     */
    public function __construct(
        public readonly string $trooper_name,
        public readonly string $event_name,
        public readonly ?string $costume_name,
        public readonly array $club_names,
        public readonly int $event_trooper_id,
    ) {}

    public static function subjectKey(): string
    {
        return self::EVENT_TROOPER_ID;
    }

    public static function isStillPending(array $data, Trooper $officer): bool
    {
        $event_trooper = EventTrooper::find($data[self::EVENT_TROOPER_ID] ?? null);

        return $event_trooper !== null
            && $event_trooper->verifiableOrganizationIdsFor($officer) !== [];
    }

    public function toMail(Trooper $notifiable): TroopVerificationRequested
    {
        return (new TroopVerificationRequested(
            $this->trooper_name,
            $this->event_name,
            $this->costume_name,
            $this->club_names,
        ))->to($notifiable->email);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Trooper $notifiable): array
    {
        $clubs = implode(', ', $this->club_names);

        return [
            'title' => __('notifications.Troop Verification Request'),
            'body' => __('notifications.:trooper confirmed :event for :clubs.', [
                'trooper' => $this->trooper_name,
                'event' => $this->event_name,
                'clubs' => $clubs,
            ]),
            'url' => '/admin/troopers/troop-verifications',
            self::EVENT_TROOPER_ID => $this->event_trooper_id,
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
