<?php

declare(strict_types=1);

namespace Tests\Unit\Messages\Events\PageData;

use App\Enums\EventStatus;
use App\Messages\Events\PageData\SharedEventPageData;
use App\Messages\Events\PageData\SharedRosterPageData;
use App\Messages\Events\Queries\GetSharedEventRoster;
use App\Models\Event;
use App\Models\EventShare;
use App\Models\EventUpload;
use App\Support\LinkPreview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\FakesMessages;
use Tests\TestCase;

class SharedPageDataTest extends TestCase
{
    use FakesMessages;
    use RefreshDatabase;

    public function test_shared_event_previews_its_name_time_and_club(): void
    {
        $event = Event::factory()->create(['status' => EventStatus::OPEN]);

        $preview = (new SharedEventPageData(event: $event))->handle()['link_preview'];

        $this->assertSame($event->name, $preview->title);
        $this->assertStringContainsString($event->time_display, $preview->description);
        $this->assertStringContainsString($event->organization->name, $preview->description);
        $this->assertSame(route('shares.og-image', $event->organization->id), $preview->image_url);
        $this->assertSame('event', $preview->type);
        $this->assertFalse($preview->large_image);
    }

    public function test_shared_event_never_previews_venue_or_contacts(): void
    {
        $event = Event::factory()->create([
            'status' => EventStatus::OPEN,
            'venue' => 'Secret Venue Hall',
            'venue_address' => '123 Hidden Lane',
            'contact_name' => 'Pat Contact',
            'contact_email' => 'pat@example.com',
        ]);

        $preview = (new SharedEventPageData(event: $event))->handle()['link_preview'];
        $text = $preview->title.' '.$preview->description;

        foreach (['Secret Venue Hall', '123 Hidden Lane', 'Pat Contact', 'pat@example.com'] as $private)
        {
            $this->assertStringNotContainsString($private, $text);
        }
    }

    public function test_shared_draft_event_gets_the_generic_preview(): void
    {
        $event = Event::factory()->create(['status' => EventStatus::DRAFT]);

        $preview = (new SharedEventPageData(event: $event))->handle()['link_preview'];

        $this->assertEquals(LinkPreview::forSite(), $preview);
    }

    public function test_shared_photo_previews_the_photo(): void
    {
        $event = Event::factory()->create(['status' => EventStatus::OPEN]);
        $upload = EventUpload::factory()->create(['event_id' => $event->id]);

        $preview = (new SharedEventPageData(event: $event, event_upload: $upload))
            ->handle()['link_preview'];

        $this->assertSame($upload->large_url, $preview->image_url);
        $this->assertSame(__('shares.Photo from :event', ['event' => $event->name]), $preview->title);
        $this->assertTrue($preview->large_image);
    }

    public function test_shared_photo_of_another_event_is_ignored(): void
    {
        $event = Event::factory()->create(['status' => EventStatus::OPEN]);
        $upload = EventUpload::factory()->create(['event_id' => Event::factory()->create()->id]);

        $preview = (new SharedEventPageData(event: $event, event_upload: $upload))
            ->handle()['link_preview'];

        $this->assertSame($event->name, $preview->title);
        $this->assertFalse($preview->large_image);
    }

    public function test_shared_roster_returns_the_share_and_its_roster(): void
    {
        $share = EventShare::factory()->forEvent(Event::factory()->create())->create();
        $roster = Event::factory()->make();
        $this->fakeMessages([GetSharedEventRoster::class => $roster]);

        $result = (new SharedRosterPageData(share: $share))->handle();

        $this->assertSame(['share' => $share, 'event' => $roster], $result);
    }
}
