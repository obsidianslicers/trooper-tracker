<?php

declare(strict_types=1);

namespace App\Messages\Events\Commands;

use App\Models\EventUpload;
use App\Services\EventImageUploadService;
use Hyperdrive\Message;

/**
 * Makes an event photo's thumbnail again from its full-size photo, at the size the app uses now.
 *
 * @method static void call(EventUpload $event_upload)
 */
final class RebuildEventUploadThumbnail extends Message
{
    public function __construct(private readonly EventUpload $event_upload) {}

    public function handle(EventImageUploadService $uploads): void
    {
        $uploads->rebuildThumbnail($this->event_upload);
    }
}
