<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Messages\Events\Commands\RebuildEventUploadThumbnail;
use App\Messages\Events\Queries\GetEventUploadsWithOutdatedThumbnails;
use Illuminate\Console\Command;
use Illuminate\Contracts\Console\Isolatable;
use Throwable;

class RebuildEventThumbnailsCommand extends Command implements Isolatable
{
    protected $signature = 'tracker:rebuild-event-thumbnails';

    protected $description = 'Rebuild event photo thumbnails that were made at an older size.';

    public function handle(): int
    {
        $rebuilt = 0;
        $failed = 0;

        foreach (GetEventUploadsWithOutdatedThumbnails::call() as $upload)
        {
            try
            {
                RebuildEventUploadThumbnail::call(event_upload: $upload);
                $rebuilt++;
            }
            catch (Throwable $e)
            {
                $failed++;
                $this->warn("Photo {$upload->id} ({$upload->image_path_lg}): {$e->getMessage()}");
            }
        }

        $this->info("Rebuilt {$rebuilt} thumbnail(s), {$failed} failed.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
