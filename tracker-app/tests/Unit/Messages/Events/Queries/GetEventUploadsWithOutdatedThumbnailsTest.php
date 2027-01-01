<?php

declare(strict_types=1);

namespace Tests\Unit\Messages\Events\Queries;

use App\Messages\Events\Queries\GetEventUploadsWithOutdatedThumbnails;
use App\Models\EventUpload;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GetEventUploadsWithOutdatedThumbnailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_handle_returns_only_uploads_with_an_outdated_thumbnail(): void
    {
        $outdated = EventUpload::factory()->create([
            EventUpload::IMAGE_PATH_LG => 'uploads/events/1/originals/a.jpg',
            EventUpload::IMAGE_PATH_SM => 'uploads/events/1/thumbnails/a.png',
        ]);
        EventUpload::factory()->create([
            EventUpload::IMAGE_PATH_LG => 'uploads/events/1/originals/b.jpg',
            EventUpload::IMAGE_PATH_SM => 'uploads/events/1/thumbnails/b-640.webp',
        ]);
        EventUpload::factory()->create([
            EventUpload::IMAGE_PATH_LG => 'legacy.jpg',
            EventUpload::IMAGE_PATH_SM => 'legacy.jpg',
        ]);

        $subject = new GetEventUploadsWithOutdatedThumbnails;
        $result = $subject->handle();

        $this->assertSame([$outdated->id], $result->pluck(EventUpload::ID)->all());
    }
}
