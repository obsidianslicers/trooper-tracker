<?php

declare(strict_types=1);

namespace Tests\Unit\Messages\Events\Queries;

use App\Messages\Events\Queries\GetAddressPosition;
use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class GetAddressPositionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_handle_returns_the_pin_of_an_event_at_the_same_address(): void
    {
        $this->located('1 Echo Base Way', 28.5, -81.4);

        $subject = new GetAddressPosition(' 1 echo BASE way  ');

        $this->assertEquals([28.5, -81.4], $subject->handle());
    }

    public function test_handle_prefers_the_latest_event(): void
    {
        $this->located('1 Echo Base Way', 28.5, -81.4);
        $this->located('1 Echo Base Way', 28.6, -81.5);

        $this->assertEquals([28.6, -81.5], GetAddressPosition::call(address: '1 Echo Base Way'));
    }

    public function test_handle_leaves_out_the_event_being_placed_and_events_without_a_pin(): void
    {
        $own = $this->located('1 Echo Base Way', 28.5, -81.4);
        Event::factory()->create([
            Event::VENUE_ADDRESS => '1 Echo Base Way',
            Event::LATITUDE => null,
            Event::LONGITUDE => null,
        ]);

        $this->assertNull(GetAddressPosition::call(
            address: '1 Echo Base Way',
            except_event_id: $own->id,
        ));
    }

    public function test_handle_returns_null_for_a_new_or_blank_address(): void
    {
        $this->located('1 Echo Base Way', 28.5, -81.4);

        $this->assertNull(GetAddressPosition::call(address: '2 Hangar Row'));
        $this->assertNull(GetAddressPosition::call(address: '  '));
    }

    private function located(string $address, float $latitude, float $longitude): Event
    {
        return Event::factory()->create([
            Event::VENUE_ADDRESS => $address,
            Event::LATITUDE => $latitude,
            Event::LONGITUDE => $longitude,
        ]);
    }
}
