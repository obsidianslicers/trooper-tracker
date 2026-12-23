<?php

declare(strict_types=1);

namespace Tests\Unit\Messages\Events\Commands;

use App\Messages\Events\Commands\GeocodeEvent;
use App\Models\Event;
use App\Services\GeocodingService;
use App\Services\GoogleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\TestCase;

class GeocodeEventTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        config([
            'services.google.maps_api_key' => 'server-key',
            'tracker.postal_code_country' => 'US',
            'tracker.geocode.daily_limit' => 25,
            'tracker.geocode.bounds' => null,
        ]);
    }

    public function test_handle_places_the_pin_from_google_inside_the_garrison_country(): void
    {
        $this->mock(GoogleService::class)
            ->shouldReceive('getLatitudeLongitude')->once()->with('1 Echo Base Way', 'US')
            ->andReturn([28.5, -81.4]);
        $event = $this->unlocatedEvent('1 Echo Base Way');

        GeocodeEvent::call(event: $event);

        $event->refresh();
        $this->assertEquals(28.5, $event->latitude);
        $this->assertEquals(-81.4, $event->longitude);
        $this->assertNull($event->geocode_failed_at);
    }

    public function test_handle_uses_openstreetmap_without_a_server_key(): void
    {
        config(['services.google.maps_api_key' => null]);
        $this->mock(GoogleService::class)->shouldNotReceive('getLatitudeLongitude');
        $this->mock(GeocodingService::class)
            ->shouldReceive('getLatitudeLongitude')->once()->with('1 Echo Base Way', 'US')
            ->andReturn([28.5, -81.4]);
        $event = $this->unlocatedEvent('1 Echo Base Way');

        GeocodeEvent::call(event: $event);

        $this->assertEquals(28.5, $event->fresh()->latitude);
    }

    public function test_handle_reuses_the_pin_of_an_earlier_event_at_the_same_address(): void
    {
        Event::factory()->create([
            Event::VENUE_ADDRESS => '1 Echo Base Way',
            Event::LATITUDE => 28.5,
            Event::LONGITUDE => -81.4,
        ]);
        $this->mock(GoogleService::class)->shouldNotReceive('getLatitudeLongitude');
        $event = $this->unlocatedEvent('  1 ECHO base way ');

        GeocodeEvent::call(event: $event);

        $this->assertEquals(28.5, $event->fresh()->latitude);
        $this->assertEquals(-81.4, $event->fresh()->longitude);
    }

    public function test_handle_tries_again_after_an_error_another_try_may_fix(): void
    {
        Exceptions::fake();
        $this->mock(GoogleService::class)
            ->shouldReceive('getLatitudeLongitude')->twice()
            ->andReturnUsing(
                fn () => throw new RuntimeException('Google geocoding returned OVER_QUERY_LIMIT'),
                fn (): array => [28.5, -81.4],
            );
        $event = $this->unlocatedEvent('1 Echo Base Way');

        GeocodeEvent::call(event: $event);

        $this->assertEquals(28.5, $event->fresh()->latitude);
        $this->assertNull($event->fresh()->geocode_failed_at);
    }

    public function test_handle_flags_an_address_that_isnt_found_without_trying_again(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');
        $this->mock(GoogleService::class)
            ->shouldReceive('getLatitudeLongitude')->once()->andReturn(null);
        $event = $this->unlocatedEvent('Nowhere at all');

        GeocodeEvent::call(event: $event);

        $event->refresh();
        $this->assertNull($event->latitude);
        $this->assertNull($event->longitude);
        $this->assertEquals('2026-12-23 10:00:00', $event->geocode_failed_at->toDateTimeString());
    }

    public function test_handle_flags_the_event_after_two_errors(): void
    {
        Exceptions::fake();
        $this->mock(GoogleService::class)
            ->shouldReceive('getLatitudeLongitude')->twice()
            ->andThrow(new RuntimeException('timed out'));
        $event = $this->unlocatedEvent('1 Echo Base Way');

        GeocodeEvent::call(event: $event);

        Exceptions::assertReported(RuntimeException::class);
        $this->assertNotNull($event->fresh()->geocode_failed_at);
    }

    public function test_handle_throws_away_a_result_outside_the_garrison_area(): void
    {
        config(['tracker.geocode.bounds' => '24.3,-87.7,31.1,-79.9']);
        $this->mock(GoogleService::class)
            ->shouldReceive('getLatitudeLongitude')->once()->andReturn([39.78, -89.65]);
        $event = $this->unlocatedEvent('1 Main St, Springfield');

        GeocodeEvent::call(event: $event);

        $this->assertNull($event->fresh()->latitude);
        $this->assertNotNull($event->fresh()->geocode_failed_at);
    }

    public function test_handle_keeps_a_result_inside_the_garrison_area(): void
    {
        config(['tracker.geocode.bounds' => '24.3,-87.7,31.1,-79.9']);
        $this->mock(GoogleService::class)
            ->shouldReceive('getLatitudeLongitude')->once()->andReturn([28.5, -81.4]);
        $event = $this->unlocatedEvent('1 Echo Base Way');

        GeocodeEvent::call(event: $event);

        $this->assertEquals(28.5, $event->fresh()->latitude);
    }

    public function test_handle_skips_the_area_check_when_the_area_is_malformed(): void
    {
        config(['tracker.geocode.bounds' => 'north,south,east,west']);
        $this->mock(GoogleService::class)
            ->shouldReceive('getLatitudeLongitude')->once()->andReturn([28.5, -81.4]);
        $event = $this->unlocatedEvent('1 Echo Base Way');

        GeocodeEvent::call(event: $event);

        $this->assertEquals(28.5, $event->fresh()->latitude);
    }

    public function test_handle_past_the_daily_limit_drops_the_old_pin_and_flags_the_event(): void
    {
        config(['tracker.geocode.daily_limit' => 1]);
        $this->mock(GoogleService::class)
            ->shouldReceive('getLatitudeLongitude')->once()->andReturn([28.5, -81.4]);
        GeocodeEvent::call(event: $this->unlocatedEvent('1 Echo Base Way'));
        $moved = Event::factory()->create([
            Event::VENUE_ADDRESS => '2 Hangar Row',
            Event::LATITUDE => 39.78,
            Event::LONGITUDE => -89.65,
        ]);

        GeocodeEvent::call(event: $moved);

        $moved->refresh();
        $this->assertNull($moved->latitude);
        $this->assertNull($moved->longitude);
        $this->assertNotNull($moved->geocode_failed_at);
    }

    public function test_handle_counts_the_daily_limit_across_events(): void
    {
        config(['tracker.geocode.daily_limit' => 2]);
        $this->mock(GoogleService::class)
            ->shouldReceive('getLatitudeLongitude')->twice()->andReturn([28.5, -81.4]);
        $first = $this->unlocatedEvent('1 Echo Base Way');
        $second = $this->unlocatedEvent('2 Hangar Row');
        $third = $this->unlocatedEvent('3 Dune Sea Road');

        GeocodeEvent::call(event: $first);
        GeocodeEvent::call(event: $second);
        GeocodeEvent::call(event: $third);

        $this->assertNotNull($second->fresh()->latitude);
        $this->assertNull($third->fresh()->latitude);
    }

    public function test_handle_counts_only_google_requests_against_the_daily_limit(): void
    {
        config(['services.google.maps_api_key' => null, 'tracker.geocode.daily_limit' => 1]);
        $this->mock(GeocodingService::class)
            ->shouldReceive('getLatitudeLongitude')->times(3)->andReturn([28.5, -81.4]);

        foreach (['1 Echo Base Way', '2 Hangar Row', '3 Dune Sea Road'] as $address)
        {
            GeocodeEvent::call(event: $this->unlocatedEvent($address));
        }
    }

    public function test_handle_has_no_daily_limit_when_it_is_zero(): void
    {
        config(['tracker.geocode.daily_limit' => 0]);
        $this->mock(GoogleService::class)
            ->shouldReceive('getLatitudeLongitude')->times(3)->andReturn([28.5, -81.4]);

        foreach (['1 Echo Base Way', '2 Hangar Row', '3 Dune Sea Road'] as $address)
        {
            GeocodeEvent::call(event: $this->unlocatedEvent($address));
        }
    }

    public function test_handle_skips_a_blank_address(): void
    {
        $this->mock(GoogleService::class)->shouldNotReceive('getLatitudeLongitude');
        $event = $this->unlocatedEvent('   ');

        GeocodeEvent::call(event: $event);

        $this->assertNull($event->fresh()->geocode_failed_at);
    }

    private function unlocatedEvent(string $venue_address): Event
    {
        return Event::factory()->create([
            Event::VENUE_ADDRESS => $venue_address,
            Event::LATITUDE => null,
            Event::LONGITUDE => null,
        ]);
    }
}
