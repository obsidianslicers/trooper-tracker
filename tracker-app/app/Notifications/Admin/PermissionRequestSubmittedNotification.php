<?php

declare(strict_types=1);

namespace App\Notifications\Admin;

use App\Enums\AdministrativeNotifications;
use App\Enums\TrooperNotifications;
use App\Mail\Admin\Troopers\PermissionRequestSubmitted;
use App\Models\PermissionRequest;
use App\Models\Trooper;
use App\Notifications\BaseNotification;

class PermissionRequestSubmittedNotification extends BaseNotification implements AwaitsDecision
{
    protected AdministrativeNotifications|TrooperNotifications|string|null $notification_category =
        AdministrativeNotifications::PERMISSION_REQUESTS;

    public const PERMISSION_REQUEST_ID = 'permission_request_id';

    public function __construct(private readonly PermissionRequest $permission_request) {}

    public static function subjectKey(): string
    {
        return self::PERMISSION_REQUEST_ID;
    }

    public static function isStillPending(array $data, Trooper $officer): bool
    {
        return PermissionRequest::whereKey($data[self::PERMISSION_REQUEST_ID] ?? null)
            ->pending()
            ->exists();
    }

    public function toMail(Trooper $notifiable): PermissionRequestSubmitted
    {
        return (new PermissionRequestSubmitted($this->permission_request))->to($notifiable->email);
    }

    public function toArray(Trooper $notifiable): array
    {
        $requester = $this->permission_request->requester?->display_name ?? 'A moderator';
        $trooper = $this->permission_request->trooper->display_name;

        return [
            'title' => __('notifications.Permission Request'),
            'body' => __('notifications.:requester has requested permission changes for :trooper.', ['requester' => $requester, 'trooper' => $trooper]),
            'url' => '/admin/troopers/permissions/approvals',
            self::PERMISSION_REQUEST_ID => $this->permission_request->id,
        ];
    }

    public function toFcm(Trooper $notifiable): array
    {
        return $this->toArray($notifiable);
    }
}
