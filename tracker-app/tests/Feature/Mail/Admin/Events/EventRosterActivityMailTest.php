<?php

declare(strict_types=1);

namespace Tests\Feature\Mail\Admin\Events;

use App\Enums\RosterAction;
use App\Mail\Admin\Events\EventRosterActivityMail;
use App\Models\Event;
use App\Models\EventShift;
use App\Models\EventTrooper;
use App\Models\Trooper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EventRosterActivityMailTest extends TestCase
{
    use RefreshDatabase;

    public function test_envelope_contains_expected_subject(): void
    {
        config(['mail.prefix' => '[TEST]']);

        $mail = new EventRosterActivityMail($this->signUp(), RosterAction::SIGNED_UP);

        $this->assertSame('[TEST] Event Roster Update', $mail->envelope()->subject);
        $this->assertSame([], $mail->attachments());
    }

    #[DataProvider('actions')]
    public function test_body_says_what_the_trooper_did(RosterAction $action, string $verb): void
    {
        $event_trooper = $this->signUp();
        $event = $event_trooper->event_shift->event;

        $html = (new EventRosterActivityMail($event_trooper, $action))->render();

        $this->assertStringContainsString("<strong>TK-1138</strong> has <strong>{$verb}</strong>", $html);
        $this->assertStringContainsString('Hoth Day Parade', $html);
        $this->assertStringContainsString($event_trooper->event_shift->time_display, $html);
        $this->assertStringContainsString(route('events.display', compact('event')), $html);
    }

    public static function actions(): array
    {
        return [
            'signed up' => [RosterAction::SIGNED_UP, 'signed up'],
            'cancelled' => [RosterAction::CANCELLED, 'cancelled'],
            're-signed up' => [RosterAction::RESIGNED_UP, 're-signed up'],
        ];
    }

    private function signUp(): EventTrooper
    {
        $event = Event::factory()->create([Event::NAME => 'Hoth Day Parade']);
        $shift = EventShift::factory()->forEvent($event)->create();

        return EventTrooper::factory()
            ->forEventShift($shift)
            ->forTrooper(Trooper::factory()->withDisplayName('TK-1138')->create())
            ->asGoing()
            ->create();
    }
}
