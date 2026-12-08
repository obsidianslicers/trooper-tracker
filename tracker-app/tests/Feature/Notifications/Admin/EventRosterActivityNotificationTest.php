<?php

declare(strict_types=1);

namespace Tests\Feature\Notifications\Admin;

use App\Enums\RosterAction;
use App\Mail\Admin\Events\EventRosterActivityMail;
use App\Models\Event;
use App\Models\EventShift;
use App\Models\EventTrooper;
use App\Models\Trooper;
use App\Notifications\Admin\EventRosterActivityNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EventRosterActivityNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_mail_goes_to_the_notifiable(): void
    {
        $coordinator = Trooper::factory()->withEmail('evco@example.com')->create();
        $subject = new EventRosterActivityNotification($this->signUp(), RosterAction::SIGNED_UP);

        $mail = $subject->toMail($coordinator);

        $this->assertInstanceOf(EventRosterActivityMail::class, $mail);
        $this->assertTrue($mail->hasTo('evco@example.com'));
    }

    #[DataProvider('actions')]
    public function test_push_text_says_what_the_trooper_did(RosterAction $action, string $body): void
    {
        $event_trooper = $this->signUp();
        $event_id = $event_trooper->event_shift->event->id;
        $subject = new EventRosterActivityNotification($event_trooper, $action);

        $payload = $subject->toFcm(Trooper::factory()->create());

        $this->assertSame([
            'title' => 'Roster Update: Hoth Day Parade',
            'body' => $body,
            'url' => "/events/details/{$event_id}",
        ], $payload);
    }

    public static function actions(): array
    {
        return [
            'signed up' => [RosterAction::SIGNED_UP, 'TK-1138 has signed up for this event.'],
            'cancelled' => [RosterAction::CANCELLED, 'TK-1138 has cancelled from this event.'],
            're-signed up' => [RosterAction::RESIGNED_UP, 'TK-1138 has re-signed up for this event.'],
        ];
    }

    private function signUp(): EventTrooper
    {
        $event = Event::factory()->create([Event::NAME => 'Hoth Day Parade']);

        return EventTrooper::factory()
            ->forEventShift(EventShift::factory()->forEvent($event)->create())
            ->forTrooper(Trooper::factory()->withDisplayName('TK-1138')->create())
            ->asGoing()
            ->create();
    }
}
