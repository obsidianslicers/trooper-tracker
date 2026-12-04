<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\EventStatus;
use App\Messages\Events\Commands\ForgetAttendanceReminders;
use App\Messages\Events\Queries\GetEventShiftsToClose;
use App\Notifications\Events\EventShiftCompletedNotification;
use Illuminate\Console\Command;

/**
 * Artisan command to close event shifts that have ended.
 *
 * This command orchestrates the process of identifying and closing event shifts
 * whose end time has passed. It delegates the query logic to GetEventShiftsToClose
 * service, updates each shift's status to CLOSED, and sends completion emails to
 * troopers who attended.
 */
class CloseEventShiftsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tracker:close-event-shifts';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Close event shifts that have ended and notify attending troopers';

    /**
     * Execute the console command.
     *
     * Orchestrates the event shift closing process by:
     * 1. Dispatching GetEventShiftsToClose to retrieve active event shifts that have ended
     * 2. Updating each shift's status to CLOSED
     * 3. Sending EventShiftComplete emails to troopers with GOING status
     */
    public function handle(): void
    {
        $event_shifts = GetEventShiftsToClose::call();

        foreach ($event_shifts as $event_shift)
        {
            $event_shift->status = EventStatus::CLOSED;
            //  this notice is the first reminder: RemindClosedEventShiftsCommand waits 3 days from here
            $event_shift->last_notified_at = now();
            $event_shift->save();

            //  EMAIL DAH TROOPAHZ!
            foreach ($event_shift->event_troopers as $event_trooper)
            {
                if ($event_trooper->intendsToGo())
                {
                    //  one reminder per troop in the notification log, not one every few days
                    ForgetAttendanceReminders::call(event_trooper: $event_trooper);

                    $event_trooper->trooper->notify(new EventShiftCompletedNotification($event_trooper));
                }
            }
        }
    }
}
