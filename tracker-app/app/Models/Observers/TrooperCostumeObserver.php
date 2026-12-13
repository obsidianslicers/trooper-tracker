<?php

declare(strict_types=1);

namespace App\Models\Observers;

use App\Messages\Troopers\Commands\Notifications\ForgetDecidedRequestNotifications;
use App\Models\TrooperCostume;
use App\Notifications\Admin\CostumeRequestSubmittedNotification;

/**
 * Handles lifecycle events for the TrooperCostume model.
 */
class TrooperCostumeObserver
{
    /**
     * Approved, or put back to pending by a revoke: either way the officers' requests change.
     */
    public function updated(TrooperCostume $trooper_costume): void
    {
        if ($trooper_costume->wasChanged(TrooperCostume::APPROVED_AT))
        {
            $this->forgetDecidedRequests($trooper_costume);
        }
    }

    /**
     * Denied, or taken off the trooper's profile while it waited.
     */
    public function deleted(TrooperCostume $trooper_costume): void
    {
        $this->forgetDecidedRequests($trooper_costume);
    }

    private function forgetDecidedRequests(TrooperCostume $trooper_costume): void
    {
        ForgetDecidedRequestNotifications::call(
            notification: CostumeRequestSubmittedNotification::class,
            subject_id: $trooper_costume->id,
        );
    }
}
