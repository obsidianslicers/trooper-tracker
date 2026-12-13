<?php

declare(strict_types=1);

namespace App\Notifications\Admin;

use App\Enums\AdministrativeNotifications;
use App\Enums\TrooperNotifications;
use App\Mail\Admin\Troopers\TrooperRequestSubmitted;
use App\Models\Trooper;
use App\Models\TrooperRequest;
use App\Notifications\BaseNotification;

class TrooperRequestSubmittedNotification extends BaseNotification implements AwaitsDecision
{
    protected AdministrativeNotifications|TrooperNotifications|string|null $notification_category = 'trooper_requests';

    public const TROOPER_REQUEST_ID = 'trooper_request_id';

    public function __construct(private readonly TrooperRequest $trooper_request) {}

    public static function subjectKey(): string
    {
        return self::TROOPER_REQUEST_ID;
    }

    public static function isStillPending(array $data, Trooper $officer): bool
    {
        return TrooperRequest::whereKey($data[self::TROOPER_REQUEST_ID] ?? null)
            ->pending()
            ->exists();
    }

    public function toMail(Trooper $notifiable): TrooperRequestSubmitted
    {
        return (new TrooperRequestSubmitted($this->trooper_request))->to($notifiable->email);
    }

    public function toArray(Trooper $notifiable): array
    {
        $trooper = $this->trooper_request->trooper;
        $org = $this->trooper_request->organization;

        return [
            'title' => __('notifications.Club Join Request'),
            'body' => __('notifications.:trooper has requested to join :organization.', ['trooper' => $trooper->display_name, 'organization' => $org->name]),
            'url' => route('admin.troopers.approvals.index', absolute: false),
            self::TROOPER_REQUEST_ID => $this->trooper_request->id,
        ];
    }

    public function toFcm(Trooper $notifiable): array
    {
        return $this->toArray($notifiable);
    }
}
