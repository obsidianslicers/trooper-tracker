<?php

declare(strict_types=1);

namespace App\Messages\Events\Queries;

use App\Models\EventUpload;
use App\Services\EventImageUploadService;
use Hyperdrive\Message;
use Illuminate\Support\LazyCollection;

/**
 * Event uploads whose thumbnail was made at another size than the app makes now. Legacy uploads
 * (a bare filename) have no thumbnail of their own and are left out.
 *
 * @method static LazyCollection<int, EventUpload> call()
 */
final class GetEventUploadsWithOutdatedThumbnails extends Message
{
    /**
     * @return LazyCollection<int, EventUpload>
     */
    public function handle(): LazyCollection
    {
        $current = '%-'.EventImageUploadService::THUMBNAIL_SIZE.'.%';

        return EventUpload::query()
            ->whereLike(EventUpload::IMAGE_PATH_LG, '%/%')
            ->whereNotLike(EventUpload::IMAGE_PATH_SM, $current)
            ->lazyById(500);
    }
}
