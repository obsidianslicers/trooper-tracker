<?php

declare(strict_types=1);

namespace Tests\Unit\Messages\Events\Queries;

use App\Enums\EventStatus;
use App\Enums\EventTrooperStatus;
use App\Messages\Events\Queries\GetOverlappingSignUps;
use App\Models\Event;
use App\Models\EventShift;
use App\Models\EventTrooper;
use App\Models\Trooper;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GetOverlappingSignUpsTest extends TestCase
{
    use RefreshDatabase;

    private Trooper $trooper;

    private EventShift $shift;

    protected function setUp(): void
    {
        parent::setUp();

        $this->trooper = Trooper::factory()->asMember()->create();
        $this->shift = $this->shiftFrom('2030-06-01 13:00', '2030-06-01 16:00');
    }

    public function test_handle_returns_a_sign_up_on_another_event_at_the_same_time(): void
    {
        $other = $this->signUpFor($this->shiftFrom('2030-06-01 15:00', '2030-06-01 18:00'));

        $result = $this->subject()->handle();

        $this->assertSame([$other->id], $result->pluck('id')->all());
        $this->assertTrue($result->first()->relationLoaded('event_shift'));
    }

    public function test_handle_returns_overlapping_sign_ups_in_shift_order(): void
    {
        $later = $this->signUpFor($this->shiftFrom('2030-06-01 15:00', '2030-06-01 17:00'));
        $earlier = $this->signUpFor($this->shiftFrom('2030-06-01 10:00', '2030-06-01 14:00'));

        $result = $this->subject()->handle();

        $this->assertSame([$earlier->id, $later->id], $result->pluck('id')->all());
    }

    public function test_handle_ignores_shifts_that_only_touch(): void
    {
        $this->signUpFor($this->shiftFrom('2030-06-01 16:00', '2030-06-01 18:00'));
        $this->signUpFor($this->shiftFrom('2030-06-01 10:00', '2030-06-01 13:00'));

        $this->assertCount(0, $this->subject()->handle());
    }

    public function test_handle_ignores_the_shift_itself(): void
    {
        $this->signUpFor($this->shift);

        $this->assertCount(0, $this->subject()->handle());
    }

    public function test_handle_ignores_other_troopers(): void
    {
        EventTrooper::factory()
            ->forEventShift($this->shiftFrom('2030-06-01 14:00', '2030-06-01 15:00'))
            ->forTrooper(Trooper::factory()->asMember()->create())
            ->asGoing()
            ->create();

        $this->assertCount(0, $this->subject()->handle());
    }

    public function test_handle_counts_sign_ups_that_still_hold_a_place(): void
    {
        foreach ([EventTrooperStatus::TENTATIVE, EventTrooperStatus::STAND_BY, EventTrooperStatus::PENDING] as $status)
        {
            $this->signUpFor($this->shiftFrom('2030-06-01 14:00', '2030-06-01 15:00'), $status);
        }

        $this->assertCount(3, $this->subject()->handle());
    }

    public function test_handle_ignores_cancelled_sign_ups(): void
    {
        $this->signUpFor($this->shiftFrom('2030-06-01 14:00', '2030-06-01 15:00'), EventTrooperStatus::CANCELLED);

        $this->assertCount(0, $this->subject()->handle());
    }

    public function test_handle_ignores_cancelled_events(): void
    {
        $shift = $this->shiftFrom('2030-06-01 14:00', '2030-06-01 15:00');
        $shift->event->update([Event::STATUS => EventStatus::CANCELLED]);
        $this->signUpFor($shift);

        $this->assertCount(0, $this->subject()->handle());
    }

    private function subject(): GetOverlappingSignUps
    {
        return new GetOverlappingSignUps($this->shift, $this->trooper);
    }

    private function shiftFrom(string $starts, string $ends): EventShift
    {
        return EventShift::factory()
            ->forEvent(Event::factory()->create())
            ->withShiftStartsAt(Carbon::parse($starts))
            ->withShiftEndsAt(Carbon::parse($ends))
            ->create();
    }

    private function signUpFor(EventShift $shift, EventTrooperStatus $status = EventTrooperStatus::GOING): EventTrooper
    {
        return EventTrooper::factory()
            ->forEventShift($shift)
            ->forTrooper($this->trooper)
            ->create([EventTrooper::STATUS => $status]);
    }
}
