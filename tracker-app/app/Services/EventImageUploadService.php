<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Event;
use App\Models\EventUpload;
use Exception;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Imagick;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface;

class EventImageUploadService
{
    /**
     * Thumbnails are up to this many pixels square: wide enough for the photo gallery's cards on
     * high-density screens. It is part of the file name, so changing it marks the existing
     * thumbnails as outdated (see GetEventUploadsWithOutdatedThumbnails).
     */
    public const THUMBNAIL_SIZE = 640;

    private const HEIC_EXTENSIONS = ['heic', 'heif'];

    /**
     * @param  array<int, UploadedFile>  $files
     */
    public function upload(Event $event, int $trooper_id, array $files, bool $is_administrative): EventImageUploadResult
    {
        $manager = ImageManager::withDriver(config('tracker.image.driver'));
        $uploads = 0;
        $failures = 0;

        foreach ($files as $file)
        {
            try
            {
                $this->processFile($event, $trooper_id, $file, $is_administrative, $manager);
                $uploads++;
            }
            catch (Exception $e)
            {
                $failures++;

                Log::error("Image upload failed for {$file->getClientOriginalName()}", ['error' => $e->getMessage()]);
            }
        }

        return new EventImageUploadResult($uploads, $failures);
    }

    /**
     * Makes the upload's thumbnail again from its full-size photo, and removes the old one.
     */
    public function rebuildThumbnail(EventUpload $upload): void
    {
        $manager = ImageManager::withDriver(config('tracker.image.driver'));
        $disk = Storage::disk('public');
        $old_path = $upload->image_path_sm;

        $image = $manager->read($disk->path($upload->image_path_lg));
        $new_path = $this->storeThumbnail($upload->event_id, $upload->image_path_lg, $manager, $image);

        // The photo itself didn't change, so its updated_at and updated_id stay as they are.
        EventUpload::whereKey($upload->id)->toBase()->update([EventUpload::IMAGE_PATH_SM => $new_path]);

        if (str_contains($old_path, '/') && !in_array($old_path, [$new_path, $upload->image_path_lg], true))
        {
            $disk->delete($old_path);
        }
    }

    private function processFile(Event $event, int $trooper_id, UploadedFile $file, bool $is_administrative, ImageManager $manager): void
    {
        $is_heic = in_array(strtolower((string) $file->getClientOriginalExtension()), self::HEIC_EXTENSIONS, true);
        $converted_bytes = $is_heic ? $this->convertHeicToPng($file) : null;
        $original_path = $this->storeOriginal($event, $file, $converted_bytes);

        try
        {
            $image = $manager->read($converted_bytes ?? $file->getPathname());
            $thumbnail_path = $this->storeThumbnail($event->id, $original_path, $manager, $image);
        }
        catch (Exception $e)
        {
            Storage::disk('public')->delete($original_path);

            throw $e;
        }

        EventUpload::create([
            EventUpload::EVENT_ID => $event->id,
            EventUpload::TROOPER_ID => $trooper_id,
            EventUpload::IMAGE_PATH_LG => $original_path,
            EventUpload::IMAGE_PATH_SM => $thumbnail_path,
            EventUpload::IS_ADMINISTRATIVE => $is_administrative,
        ]);
    }

    private function convertHeicToPng(UploadedFile $file): string
    {
        if (! extension_loaded('imagick'))
        {
            throw new Exception('The Imagick PHP extension is required to process HEIC/HEIF images.');
        }

        $imagick = new Imagick($file->getPathname());
        $imagick->setImageFormat('png');

        return $imagick->getImageBlob();
    }

    private function storeOriginal(Event $event, UploadedFile $file, ?string $converted_bytes): string
    {
        $directory = "uploads/events/{$event->id}/originals";

        if ($converted_bytes === null)
        {
            return $file->store($directory, 'public');
        }

        $filename = pathinfo($file->hashName(), PATHINFO_FILENAME).'.png';

        Storage::disk('public')->put("{$directory}/{$filename}", $converted_bytes);

        return "{$directory}/{$filename}";
    }

    private function buildSquareCanvas(ImageManager $manager, ImageInterface $image): ImageInterface
    {
        $size = max($image->width(), $image->height());
        $canvas = $manager->create($size, $size)->fill('rgba(0,0,0,0)');
        $canvas->place($image, 'center');

        return $canvas;
    }

    private function storeThumbnail(
        int $event_id,
        string $original_path,
        ImageManager $manager,
        ImageInterface $image,
    ): string {
        $canvas = $this->buildSquareCanvas($manager, $image->scaleDown(self::THUMBNAIL_SIZE, self::THUMBNAIL_SIZE));

        // WebP keeps the transparent edges at a fraction of PNG's size, but GD can be built without it.
        $extension = $manager->driver()->supports('webp') ? 'webp' : 'png';
        $filename = pathinfo($original_path, PATHINFO_FILENAME).'-'.self::THUMBNAIL_SIZE.'.'.$extension;
        $thumbnail_path = "uploads/events/{$event_id}/thumbnails/{$filename}";

        if (!Storage::disk('public')->put($thumbnail_path, $canvas->encodeByExtension($extension)))
        {
            throw new Exception("Could not write the thumbnail {$thumbnail_path}.");
        }

        return $thumbnail_path;
    }
}
