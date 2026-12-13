<?php

declare(strict_types=1);

namespace App\Notifications\Admin;

use App\Enums\AdministrativeNotifications;
use App\Enums\TrooperNotifications;
use App\Mail\Admin\Troopers\CostumeRequestSubmitted;
use App\Models\Trooper;
use App\Models\TrooperCostume;
use App\Notifications\BaseNotification;

/**
 * Tells an officer that a trooper added a costume waiting for their approval.
 */
class CostumeRequestSubmittedNotification extends BaseNotification implements AwaitsDecision
{
    protected AdministrativeNotifications|TrooperNotifications|string|null $notification_category =
        AdministrativeNotifications::COSTUME_REQUESTS;

    public const TROOPER_COSTUME_IDS = 'trooper_costume_ids';

    /**
     * @param  array<int, string>  $club_names
     * @param  array<int, int>  $trooper_costume_ids  The pending rows this officer can review
     */
    public function __construct(
        public readonly string $trooper_name,
        public readonly string $costume_name,
        public readonly array $club_names,
        public readonly array $trooper_costume_ids,
    ) {}

    public static function subjectKey(): string
    {
        return self::TROOPER_COSTUME_IDS;
    }

    public static function isStillPending(array $data, Trooper $officer): bool
    {
        return TrooperCostume::onlyPending()
            ->whereIn(TrooperCostume::ID, $data[self::TROOPER_COSTUME_IDS] ?? [])
            ->moderatedBy($officer)
            ->exists();
    }

    public function toMail(Trooper $notifiable): CostumeRequestSubmitted
    {
        return (new CostumeRequestSubmitted(
            $this->trooper_name,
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
            'title' => __('notifications.Costume Approval Request'),
            'body' => __('notifications.:trooper added :costume for :clubs.', [
                'trooper' => $this->trooper_name,
                'costume' => $this->costume_name,
                'clubs' => $clubs,
            ]),
            'url' => '/admin/troopers/costume-approvals',
            self::TROOPER_COSTUME_IDS => $this->trooper_costume_ids,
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
