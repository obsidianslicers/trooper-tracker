<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Requests\Admin\Events\Commands;

use App\Enums\EventStatus;
use App\Http\Requests\Admin\Events\Commands\UpdateEventShiftsRequest;
use App\Models\Event;
use App\Models\EventShift;
use App\Models\Organization;
use App\Models\Trooper;
use App\Models\TrooperAssignment;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Mockery;
use Tests\TestCase;

class UpdateEventShiftsRequestTest extends TestCase
{
    use RefreshDatabase;

    private Trooper $moderator;

    private Organization $organization;

    private Event $event;

    protected function setUp(): void
    {
        parent::setUp();

        $this->organization = Organization::factory()->create();
        $this->moderator = Trooper::factory()->asModerator()->create();

        TrooperAssignment::factory()->create([
            TrooperAssignment::TROOPER_ID => $this->moderator->id,
            TrooperAssignment::ORGANIZATION_ID => $this->organization->id,
            TrooperAssignment::IS_MODERATOR => true,
        ]);

        $this->event = Event::factory()->create([
            Event::ORGANIZATION_ID => $this->organization->id,
        ]);

        $this->actingAs($this->moderator);
    }

    /**
     * Helper method to set up a mocked route parameter
     */
    private function setupMockedRoute(UpdateEventShiftsRequest $request, ?Event $event): void
    {
        $mock_route = Mockery::mock();
        $mock_route->shouldReceive('parameter')
            ->with('event')
            ->andReturn($event);
        $mock_route->shouldReceive('parameter')
            ->with('event', Mockery::any())
            ->andReturn($event);
        $request->setRouteResolver(fn () => $mock_route);
    }

    public function test_authorize_returns_true_for_moderator(): void
    {
        $subject = new UpdateEventShiftsRequest;
        $subject->setUserResolver(fn () => $this->moderator);
        $this->setupMockedRoute($subject, $this->event);

        $this->assertTrue($subject->authorize());
    }

    public function test_authorize_throws_exception_when_event_not_found(): void
    {
        $this->expectException(AuthorizationException::class);
        $this->expectExceptionMessage('Event not found or unauthorized.');

        $subject = new UpdateEventShiftsRequest;
        $subject->setUserResolver(fn () => $this->moderator);
        $this->setupMockedRoute($subject, null);

        $subject->authorize();
    }

    public function test_rules_requires_shift_date(): void
    {
        $subject = new UpdateEventShiftsRequest;
        $this->setupMockedRoute($subject, $this->event);
        $rules = $subject->rules();

        $this->assertArrayHasKey('shifts.*.date', $rules);
        $this->assertContains('required', $rules['shifts.*.date']);
    }

    public function test_rules_validates_shift_date_is_date(): void
    {
        $subject = new UpdateEventShiftsRequest;
        $this->setupMockedRoute($subject, $this->event);
        $rules = $subject->rules();

        $this->assertContains('date', $rules['shifts.*.date']);
    }

    public function test_rules_requires_starts_at(): void
    {
        $subject = new UpdateEventShiftsRequest;
        $this->setupMockedRoute($subject, $this->event);
        $rules = $subject->rules();

        $this->assertArrayHasKey('shifts.*.starts_at', $rules);
        $this->assertContains('required', $rules['shifts.*.starts_at']);
    }

    public function test_rules_validates_starts_at_format(): void
    {
        $subject = new UpdateEventShiftsRequest;
        $this->setupMockedRoute($subject, $this->event);

        $validator = Validator::make(
            [
                'shifts' => [
                    [
                        'date' => '2024-01-15',
                        'starts_at' => 'invalid-time',
                        'ends_at' => '14:00',
                    ],
                ],
            ],
            $subject->rules()
        );

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('shifts.0.starts_at', $validator->errors()->toArray());
    }

    public function test_rules_requires_ends_at(): void
    {
        $subject = new UpdateEventShiftsRequest;
        $this->setupMockedRoute($subject, $this->event);
        $rules = $subject->rules();

        $this->assertArrayHasKey('shifts.*.ends_at', $rules);
        $this->assertContains('required', $rules['shifts.*.ends_at']);
    }

    public function test_rules_validates_ends_at_format(): void
    {
        $subject = new UpdateEventShiftsRequest;
        $this->setupMockedRoute($subject, $this->event);

        $validator = Validator::make(
            [
                'shifts' => [
                    [
                        'date' => '2024-01-15',
                        'starts_at' => '10:00',
                        'ends_at' => 'invalid-time',
                    ],
                ],
            ],
            $subject->rules()
        );

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('shifts.0.ends_at', $validator->errors()->toArray());
    }

    public function test_rules_validates_status_is_nullable(): void
    {
        $subject = new UpdateEventShiftsRequest;
        $this->setupMockedRoute($subject, $this->event);
        $rules = $subject->rules();

        $this->assertArrayHasKey('shifts.*.status', $rules);
        $this->assertContains('nullable', $rules['shifts.*.status']);
    }

    public function test_rules_validates_status_is_valid_enum(): void
    {
        $subject = new UpdateEventShiftsRequest;
        $this->setupMockedRoute($subject, $this->event);

        $validator = Validator::make(
            [
                'shifts' => [
                    [
                        'date' => '2024-01-15',
                        'starts_at' => '10:00',
                        'ends_at' => '14:00',
                        'status' => 'invalid-status',
                    ],
                ],
            ],
            $subject->rules()
        );

        $this->assertTrue($validator->fails());
    }

    public function test_rules_accepts_valid_shift_data(): void
    {
        $subject = new UpdateEventShiftsRequest;
        $this->setupMockedRoute($subject, $this->event);

        $validator = Validator::make(
            [
                'shifts' => [
                    [
                        'date' => '2024-01-15',
                        'starts_at' => '10:00',
                        'ends_at' => '14:00',
                        'status' => EventStatus::OPEN->value,
                    ],
                ],
            ],
            $subject->rules()
        );

        $this->assertFalse($validator->fails());
    }

    public function test_rules_accepts_multiple_shifts(): void
    {
        $subject = new UpdateEventShiftsRequest;
        $this->setupMockedRoute($subject, $this->event);

        $validator = Validator::make(
            [
                'shifts' => [
                    [
                        'date' => '2024-01-15',
                        'starts_at' => '10:00',
                        'ends_at' => '14:00',
                        'status' => EventStatus::OPEN->value,
                    ],
                    [
                        'date' => '2024-01-16',
                        'starts_at' => '15:00',
                        'ends_at' => '18:00',
                        'status' => EventStatus::CLOSED->value,
                    ],
                ],
            ],
            $subject->rules()
        );

        $this->assertFalse($validator->fails());
    }

    public function test_with_validator_rejects_ends_at_equal_to_starts_at(): void
    {
        $validator = $this->makeValidator([
            'shifts' => [
                [
                    'date' => '2024-01-15',
                    'starts_at' => '10:00',
                    'ends_at' => '10:00',
                    'status' => EventStatus::OPEN->value,
                ],
            ],
        ]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('shifts.0.ends_at', $validator->errors()->toArray());
        $this->assertSame(
            'End time must be after start time.',
            $validator->errors()->first('shifts.0.ends_at'),
        );
    }

    public function test_with_validator_rejects_ends_at_before_starts_at(): void
    {
        $validator = $this->makeValidator([
            'shifts' => [
                [
                    'date' => '2024-01-15',
                    'starts_at' => '10:00',
                    'ends_at' => '09:59',
                    'status' => EventStatus::OPEN->value,
                ],
            ],
        ]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('shifts.0.ends_at', $validator->errors()->toArray());
    }

    public function test_with_validator_accepts_ends_at_after_starts_at(): void
    {
        $validator = $this->makeValidator([
            'shifts' => [
                [
                    'date' => '2024-01-15',
                    'starts_at' => '10:00',
                    'ends_at' => '10:01',
                    'status' => EventStatus::OPEN->value,
                ],
            ],
        ]);

        $this->assertFalse($validator->fails());
    }

    public function test_with_validator_rejects_duplicate_shift_date_and_start_time(): void
    {
        $validator = $this->makeValidator([
            'shifts' => [
                [
                    'date' => '2024-01-15',
                    'starts_at' => '10:00',
                    'ends_at' => '11:00',
                    'status' => EventStatus::OPEN->value,
                ],
                [
                    'date' => '2024-01-15',
                    'starts_at' => '10:00',
                    'ends_at' => '12:00',
                    'status' => EventStatus::OPEN->value,
                ],
            ],
        ]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('shifts.1.starts_at', $validator->errors()->toArray());
        $this->assertSame(
            'Shift date and start time must be unique.',
            $validator->errors()->first('shifts.1.starts_at'),
        );
    }

    public function test_with_validator_rejects_new_shift_starting_with_a_saved_shift(): void
    {
        $this->createShift('2024-01-15 10:00:00', '2024-01-15 11:00:00');

        $validator = $this->makeValidator([
            'shifts' => [
                -1 => [
                    'date' => '2024-01-15',
                    'starts_at' => '10:00',
                    'ends_at' => '12:00',
                ],
            ],
        ]);

        $this->assertTrue($validator->fails());
        $this->assertSame(
            'Shift date and start time must be unique.',
            $validator->errors()->first('shifts.-1.starts_at'),
        );
    }

    public function test_with_validator_rejects_moving_a_shift_onto_another_shifts_start(): void
    {
        $this->createShift('2024-01-15 10:00:00', '2024-01-15 11:00:00');
        $moved = $this->createShift('2024-01-15 12:00:00', '2024-01-15 13:00:00');

        $validator = $this->makeValidator([
            'shifts' => [
                $moved->id => [
                    'date' => '2024-01-15',
                    'starts_at' => '10:00',
                    'ends_at' => '13:00',
                ],
            ],
        ]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey("shifts.{$moved->id}.starts_at", $validator->errors()->toArray());
    }

    public function test_with_validator_accepts_saved_shift_keeping_its_start_time(): void
    {
        $shift = $this->createShift('2024-01-15 10:00:00', '2024-01-15 11:00:00');

        $validator = $this->makeValidator([
            'shifts' => [
                $shift->id => [
                    'date' => '2024-01-15',
                    'starts_at' => '10:00',
                    'ends_at' => '12:00',
                ],
            ],
        ]);

        $this->assertFalse($validator->fails());
    }

    public function test_with_validator_rejects_non_array_stations(): void
    {
        $validator = $this->makeValidator([
            'shifts' => [
                [
                    'date' => '2024-01-15',
                    'starts_at' => '10:00',
                    'ends_at' => '11:00',
                    'status' => EventStatus::OPEN->value,
                    'stations' => '2',
                ],
            ],
        ]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('shifts.0.stations', $validator->errors()->toArray());
        $this->assertSame(
            'Stations must be a list of station entries.',
            $validator->errors()->first('shifts.0.stations'),
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function makeValidator(array $data): \Illuminate\Validation\Validator
    {
        $subject = new UpdateEventShiftsRequest;
        $subject->setUserResolver(fn () => $this->moderator);
        $this->setupMockedRoute($subject, $this->event);
        $subject->merge($data);

        $validator = Validator::make($data, $subject->rules());
        $subject->withValidator($validator);

        return $validator;
    }

    private function createShift(string $starts_at, string $ends_at): EventShift
    {
        return EventShift::factory()->create([
            EventShift::EVENT_ID => $this->event->id,
            EventShift::SHIFT_STARTS_AT => $starts_at,
            EventShift::SHIFT_ENDS_AT => $ends_at,
        ]);
    }
}
