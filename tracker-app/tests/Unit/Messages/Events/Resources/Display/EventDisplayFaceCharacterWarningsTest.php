<?php

declare(strict_types=1);

namespace Tests\Unit\Messages\Events\Resources\Display;

use App\Enums\EventTrooperStatus;
use App\Messages\Events\Resources\Display\EventDisplayFaceCharacterWarnings;
use App\Models\Costume;
use App\Models\Event;
use App\Models\EventShift;
use App\Models\EventTrooper;
use App\Models\Trooper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventDisplayFaceCharacterWarningsTest extends TestCase
{
    use RefreshDatabase;

    private EventShift $shift;

    private Costume $anh_vader;

    private Costume $esb_vader;

    protected function setUp(): void
    {
        parent::setUp();

        $this->shift = EventShift::factory()->forEvent(Event::factory()->create())->create();
        $this->anh_vader = Costume::factory()->withName('Darth Vader: ANH')->withFaceCharacter('Darth Vader')->create();
        $this->esb_vader = Costume::factory()->withName('Darth Vader: ESB')->withFaceCharacter('Darth Vader')->create();
    }

    public function test_for_warns_about_another_costume_of_a_character_someone_has_on_the_shift(): void
    {
        $this->signUp('Jane Doe', $this->anh_vader);

        $warnings = EventDisplayFaceCharacterWarnings::for($this->shift, [$this->esb_vader->id]);

        $this->assertSame(
            [$this->esb_vader->id => 'Jane Doe is already signed up as Darth Vader on this shift.'],
            $warnings,
        );
    }

    public function test_for_names_everyone_who_has_the_character(): void
    {
        $this->signUp('Jane Doe', $this->anh_vader);
        $this->signUp('John Roe', $this->esb_vader);

        $warnings = EventDisplayFaceCharacterWarnings::for($this->shift, [$this->anh_vader->id]);

        $this->assertSame(
            'Jane Doe and John Roe are already signed up as Darth Vader on this shift.',
            $warnings[$this->anh_vader->id],
        );
    }

    public function test_for_matches_characters_whatever_their_case(): void
    {
        $this->signUp('Jane Doe', Costume::factory()->withFaceCharacter('darth vader ')->create());

        $this->assertArrayHasKey(
            $this->anh_vader->id,
            EventDisplayFaceCharacterWarnings::for($this->shift, [$this->anh_vader->id]),
        );
    }

    public function test_for_ignores_other_shifts_of_the_event(): void
    {
        $other_shift = EventShift::factory()->forEvent($this->shift->event)->create();
        $this->signUp('Jane Doe', $this->anh_vader, $other_shift);

        $this->assertSame([], EventDisplayFaceCharacterWarnings::for($this->shift, [$this->esb_vader->id]));
    }

    public function test_for_counts_only_sign_ups_that_still_hold_a_place(): void
    {
        foreach ([EventTrooperStatus::CANCELLED, EventTrooperStatus::NOT_PICKED] as $status)
        {
            $this->signUp('Gone '.$status->value, $this->anh_vader, status: $status);
        }

        $this->assertSame([], EventDisplayFaceCharacterWarnings::for($this->shift, [$this->esb_vader->id]));

        $this->signUp('Maybe', $this->anh_vader, status: EventTrooperStatus::STAND_BY);

        $this->assertCount(1, EventDisplayFaceCharacterWarnings::for($this->shift->fresh(), [$this->esb_vader->id]));
    }

    public function test_for_ignores_backup_costumes(): void
    {
        $sign_up = $this->signUp('Jane Doe', Costume::factory()->create());
        $sign_up->update([EventTrooper::BACKUP_COSTUME_ID => $this->anh_vader->id]);

        $this->assertSame([], EventDisplayFaceCharacterWarnings::for($this->shift, [$this->esb_vader->id]));
    }

    public function test_for_does_not_count_the_sign_up_being_edited(): void
    {
        $mine = $this->signUp('Jane Doe', $this->anh_vader);

        $this->assertSame(
            [],
            EventDisplayFaceCharacterWarnings::for($this->shift, [$this->esb_vader->id], $mine),
        );
    }

    public function test_for_skips_costumes_that_are_not_face_characters(): void
    {
        $this->signUp('Jane Doe', $this->anh_vader);
        $stormtrooper = Costume::factory()->create();

        $this->assertSame([], EventDisplayFaceCharacterWarnings::for($this->shift, [$stormtrooper->id]));
    }

    public function test_options_put_the_warning_on_each_taken_costume(): void
    {
        $this->signUp('Jane Doe', $this->anh_vader);
        $stormtrooper = Costume::factory()->withName('Stormtrooper')->create();

        $options = EventDisplayFaceCharacterWarnings::options($this->shift, [
            $this->esb_vader->id => 'Darth Vader: ESB',
            $stormtrooper->id => 'Stormtrooper',
        ]);

        $this->assertSame([
            [
                'value' => (string) $this->esb_vader->id,
                'label' => 'Darth Vader: ESB',
                'warning' => 'Jane Doe is already signed up as Darth Vader on this shift.',
            ],
            ['value' => (string) $stormtrooper->id, 'label' => 'Stormtrooper'],
        ], $options);
    }

    private function signUp(
        string $name,
        Costume $costume,
        ?EventShift $shift = null,
        EventTrooperStatus $status = EventTrooperStatus::GOING,
    ): EventTrooper {
        return EventTrooper::factory()
            ->forEventShift($shift ?? $this->shift)
            ->forTrooper(Trooper::factory()->asMember()->create([Trooper::DISPLAY_NAME => $name]))
            ->create([EventTrooper::STATUS => $status, EventTrooper::COSTUME_ID => $costume->id]);
    }
}
