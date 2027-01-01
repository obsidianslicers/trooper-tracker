<?php

declare(strict_types=1);

namespace Tests\Feature\Console\Commands;

use App\Messages\Events\Commands\RebuildEventUploadThumbnail;
use App\Messages\Events\Queries\GetEventUploadsWithOutdatedThumbnails;
use App\Models\EventUpload;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\LazyCollection;
use Tests\Concerns\FakesMessages;
use Tests\TestCase;

class RebuildEventThumbnailsCommandTest extends TestCase
{
    use FakesMessages;
    use RefreshDatabase;

    public function test_rebuilds_each_outdated_thumbnail(): void
    {
        $upload = EventUpload::factory()->create();
        $messages = $this->fakeMessages([
            GetEventUploadsWithOutdatedThumbnails::class => LazyCollection::make([$upload]),
            RebuildEventUploadThumbnail::class => null,
        ]);

        $this->artisan('tracker:rebuild-event-thumbnails')
            ->expectsOutput('Rebuilt 1 thumbnail(s), 0 failed.')
            ->assertExitCode(0);

        $messages->assertCalled(
            RebuildEventUploadThumbnail::class,
            fn (array $params): bool => $params['event_upload']->id === $upload->id,
        );
    }

    public function test_reports_a_failed_photo_and_carries_on(): void
    {
        [$broken, $fine] = EventUpload::factory()->count(2)->create();
        $this->fakeMessages([
            GetEventUploadsWithOutdatedThumbnails::class => LazyCollection::make([$broken, $fine]),
            RebuildEventUploadThumbnail::class => fn (array $params) => $params['event_upload']->is($broken)
                ? throw new Exception('Unreadable photo.')
                : null,
        ]);

        $this->artisan('tracker:rebuild-event-thumbnails')
            ->expectsOutputToContain('Unreadable photo.')
            ->expectsOutput('Rebuilt 1 thumbnail(s), 1 failed.')
            ->assertExitCode(1);
    }
}
