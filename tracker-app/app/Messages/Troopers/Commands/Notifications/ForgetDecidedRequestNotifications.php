<?php

declare(strict_types=1);

namespace App\Messages\Troopers\Commands\Notifications;

use App\Models\Trooper;
use App\Models\TrooperNotification;
use App\Notifications\Admin\AwaitsDecision;
use Hyperdrive\Message;

/**
 * Deletes the officers' copies of an approval notification once what it asks about is
 * decided, from the bell, the notifications page and the mobile app's inbox (which reads the
 * same rows). A copy that still points at something its officer can decide stays: a costume
 * notification can cover a club the officer hasn't reviewed yet.
 *
 * Push messages already on a phone and emails can't be recalled.
 *
 * @method static int call(string $notification, int $subject_id)
 */
final class ForgetDecidedRequestNotifications extends Message
{
    /**
     * @param  class-string<AwaitsDecision>  $notification
     */
    public function __construct(
        private readonly string $notification,
        private readonly int $subject_id,
    ) {}

    /**
     * @return int How many were deleted.
     */
    public function handle(): int
    {
        $notification = $this->notification;

        $decided = TrooperNotification::query()
            ->where(TrooperNotification::TYPE, $notification)
            ->where(TrooperNotification::NOTIFIABLE_TYPE, (new Trooper)->getMorphClass())
            ->whereJsonContains(
                TrooperNotification::DATA.'->'.$notification::subjectKey(),
                $this->subject_id,
            )
            ->with('notifiable')
            ->get()
            ->reject(fn (TrooperNotification $row): bool => $row->notifiable instanceof Trooper
                && $notification::isStillPending($row->data, $row->notifiable));

        if ($decided->isEmpty())
        {
            return 0;
        }

        return TrooperNotification::whereKey($decided->modelKeys())->delete();
    }
}
