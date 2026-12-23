<?php

declare(strict_types=1);

namespace Tests\Unit\Models\Observers;

use App\Events\EventDetailsChanged;
use App\Models\Event;
use App\Models\Observers\EventObserver;
use App\Models\Organization;
use App\Services\GeocodingService;
use App\Services\GoogleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event as EventFacade;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Queue;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class EventObserverTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_sets_primary_organization_to_top_level_club(): void
    {
        $club = Organization::factory()->asOrganization()->create();
        $region = Organization::factory()->asRegion()->withParent($club)->create();

        $subject = new EventObserver;
        $event = Event::factory()->withOrganization($region)->make();

        $subject->creating($event);

        $this->assertSame($club->id, $event->primary_organization_id);
    }

    public function test_updating_re_derives_primary_organization_when_hosting_organization_changes(): void
    {
        $original_club = Organization::factory()->asOrganization()->create();
        $new_club = Organization::factory()->asOrganization()->create();
        $new_region = Organization::factory()->asRegion()->withParent($new_club)->create();

        $event = Event::factory()->withOrganization($original_club)->create();

        $event->organization_id = $new_region->id;

        $subject = new EventObserver;
        $subject->updating($event);

        $this->assertSame($new_club->id, $event->primary_organization_id);
    }

    public function test_updating_leaves_primary_organization_untouched_when_hosting_organization_unchanged(): void
    {
        $club = Organization::factory()->asOrganization()->create();
        $event = Event::factory()->withOrganization($club)->create();

        $event->name = 'Renamed Event';

        $subject = new EventObserver;
        $subject->updating($event);

        $this->assertSame($club->id, $event->primary_organization_id);
    }

    public function test_updated_fires_event_details_changed_with_the_changed_fields(): void
    {
        Queue::fake();
        $event = Event::factory()->create();
        EventFacade::fake([EventDetailsChanged::class]);

        $event->name = 'Renamed Event';
        $event->save();

        EventFacade::assertDispatched(EventDetailsChanged::class, fn (EventDetailsChanged $changed): bool => $changed->event->is($event)
            && $changed->changed_fields === [Event::NAME]);
    }

    public function test_updated_does_not_fire_event_details_changed_for_other_fields(): void
    {
        Queue::fake();
        $event = Event::factory()->create();
        EventFacade::fake([EventDetailsChanged::class]);

        $event->contact_name = 'Updated contact';
        $event->save();

        EventFacade::assertNotDispatched(EventDetailsChanged::class);
    }

    public function test_creating_without_a_hosting_organization_leaves_primary_organization_empty(): void
    {
        $event = Event::factory()->make([
            Event::ORGANIZATION_ID => null,
            Event::PRIMARY_ORGANIZATION_ID => null,
        ]);

        (new EventObserver)->creating($event);

        $this->assertNull($event->primary_organization_id);
    }

    public function test_created_geocodes_with_google_when_a_maps_key_is_set(): void
    {
        $this->outsideTesting();
        config(['services.google.maps_api_key' => 'key']);
        $this->mock(GoogleService::class)
            ->shouldReceive('getLatitudeLongitude')->once()->with('1 Echo Base Way', Mockery::any())
            ->andReturn([41.88, -87.63]);
        $this->mock(GeocodingService::class)->shouldNotReceive('getLatitudeLongitude');
        $event = $this->unlocatedEvent('1 Echo Base Way');

        (new EventObserver)->created($event);

        $this->assertEquals(41.88, $event->latitude);
        $this->assertEquals(-87.63, $event->longitude);
    }

    public function test_created_geocodes_with_nominatim_without_a_maps_key(): void
    {
        $this->outsideTesting();
        config(['services.google.maps_api_key' => null]);
        $this->mock(GoogleService::class)->shouldNotReceive('getLatitudeLongitude');
        $this->mock(GeocodingService::class)
            ->shouldReceive('getLatitudeLongitude')->once()->with('1 Echo Base Way', Mockery::any())
            ->andReturn([41.88, -87.63]);
        $event = $this->unlocatedEvent('1 Echo Base Way');

        (new EventObserver)->created($event);

        $this->assertEquals(41.88, $event->latitude);
        $this->assertEquals(-87.63, $event->longitude);
    }

    public function test_created_skips_geocoding_a_blank_address(): void
    {
        $this->outsideTesting();
        $this->mock(GoogleService::class)->shouldNotReceive('getLatitudeLongitude');
        $this->mock(GeocodingService::class)->shouldNotReceive('getLatitudeLongitude');
        $event = $this->unlocatedEvent('   ');

        (new EventObserver)->created($event);

        $this->assertNull($event->latitude);
    }

    public function test_created_reports_a_geocoding_failure_instead_of_throwing(): void
    {
        $this->outsideTesting();
        Exceptions::fake();
        config(['services.google.maps_api_key' => null]);
        $this->mock(GeocodingService::class)
            ->shouldReceive('getLatitudeLongitude')->andThrow(new RuntimeException('rate limited'));
        $event = $this->unlocatedEvent('1 Echo Base Way');

        (new EventObserver)->created($event);

        Exceptions::assertReported(RuntimeException::class);
        $this->assertNull($event->latitude);
    }

    public function test_updated_geocodes_again_when_the_address_changes(): void
    {
        Queue::fake();
        $event = Event::factory()->create([Event::VENUE_ADDRESS => '1 Echo Base Way']);
        $this->outsideTesting();
        config(['services.google.maps_api_key' => null]);
        $this->mock(GeocodingService::class)
            ->shouldReceive('getLatitudeLongitude')->once()->with('2 Hangar Row', Mockery::any())
            ->andReturn([41.88, -87.63]);

        $event->venue_address = '2 Hangar Row';
        $event->save();
    }

    public function test_a_new_event_is_saved_with_the_coordinates_of_its_address(): void
    {
        Queue::fake();
        $this->outsideTesting();
        config(['services.google.maps_api_key' => null]);
        $this->mock(GeocodingService::class)
            ->shouldReceive('getLatitudeLongitude')->once()->andReturn([41.88, -87.63]);

        $event = Event::factory()->create([
            Event::VENUE_ADDRESS => '1 Echo Base Way',
            Event::LATITUDE => null,
            Event::LONGITUDE => null,
        ]);

        $this->assertEquals(41.88, $event->fresh()->latitude);
        $this->assertEquals(-87.63, $event->fresh()->longitude);
    }

    public function test_a_changed_address_saves_its_new_coordinates(): void
    {
        Queue::fake();
        $event = Event::factory()->create([Event::VENUE_ADDRESS => '1 Echo Base Way']);
        $this->outsideTesting();
        config(['services.google.maps_api_key' => null]);
        $this->mock(GeocodingService::class)
            ->shouldReceive('getLatitudeLongitude')->once()->with('2 Hangar Row', Mockery::any())
            ->andReturn([39.78, -89.65]);

        $event->venue_address = '2 Hangar Row';
        $event->save();

        $this->assertEquals(39.78, $event->fresh()->latitude);
        $this->assertEquals(-89.65, $event->fresh()->longitude);
    }

    public function test_created_keeps_the_pin_a_copied_event_brings(): void
    {
        $this->outsideTesting();
        $this->mock(GoogleService::class)->shouldNotReceive('getLatitudeLongitude');
        $this->mock(GeocodingService::class)->shouldNotReceive('getLatitudeLongitude');
        $event = Event::factory()->make([
            Event::VENUE_ADDRESS => '1 Echo Base Way',
            Event::LATITUDE => 41.5,
            Event::LONGITUDE => -88.1,
        ]);

        (new EventObserver)->created($event);

        $this->assertEquals(41.5, $event->latitude);
    }

    public function test_a_pin_moved_by_hand_wins_over_the_new_address(): void
    {
        Queue::fake();
        $event = Event::factory()->create([Event::VENUE_ADDRESS => '1 Echo Base Way']);
        $this->outsideTesting();
        $this->mock(GeocodingService::class)->shouldNotReceive('getLatitudeLongitude');

        $event->venue_address = '2 Hangar Row';
        $event->latitude = 41.5;
        $event->longitude = -88.1;
        $event->save();

        $this->assertEquals(41.5, $event->fresh()->latitude);
        $this->assertEquals(-88.1, $event->fresh()->longitude);
    }

    public function test_a_changed_address_still_notifies_about_the_address(): void
    {
        Queue::fake();
        EventFacade::fake([EventDetailsChanged::class]);
        $event = Event::factory()->create([Event::VENUE_ADDRESS => '1 Echo Base Way']);
        $this->outsideTesting();
        config(['services.google.maps_api_key' => null]);
        $this->mock(GeocodingService::class)
            ->shouldReceive('getLatitudeLongitude')->once()->andReturn([39.78, -89.65]);

        $event->venue_address = '2 Hangar Row';
        $event->save();

        EventFacade::assertDispatched(
            EventDetailsChanged::class,
            fn (EventDetailsChanged $e): bool => $e->changed_fields === [Event::VENUE_ADDRESS],
        );
    }

    public function test_updated_leaves_coordinates_alone_when_the_address_is_unchanged(): void
    {
        Queue::fake();
        $event = Event::factory()->create();
        $this->outsideTesting();
        $this->mock(GoogleService::class)->shouldNotReceive('getLatitudeLongitude');
        $this->mock(GeocodingService::class)->shouldNotReceive('getLatitudeLongitude');

        $event->name = 'Renamed Event';
        $event->save();
    }

    public function test_a_pin_placed_by_hand_clears_a_geocoding_failure(): void
    {
        Queue::fake();
        $event = Event::factory()->create([
            Event::LATITUDE => null,
            Event::LONGITUDE => null,
            Event::GEOCODE_FAILED_AT => now(),
        ]);

        $event->latitude = 41.5;
        $event->longitude = -88.1;
        $event->save();

        $this->assertNull($event->fresh()->geocode_failed_at);
    }

    public function test_saving_without_a_pin_keeps_the_geocoding_failure(): void
    {
        Queue::fake();
        $event = Event::factory()->create([
            Event::LATITUDE => null,
            Event::LONGITUDE => null,
            Event::GEOCODE_FAILED_AT => now(),
        ]);

        $event->name = 'Renamed Event';
        $event->save();

        $this->assertNotNull($event->fresh()->geocode_failed_at);
    }

    private function unlocatedEvent(string $venue_address): Event
    {
        return Event::factory()->make([
            Event::VENUE_ADDRESS => $venue_address,
            Event::LATITUDE => null,
            Event::LONGITUDE => null,
        ]);
    }

    /**
     * The observer never geocodes while app.env is "testing", so these tests step outside it.
     */
    private function outsideTesting(): void
    {
        config(['app.env' => 'production']);
    }
}
