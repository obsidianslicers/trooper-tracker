<?php

declare(strict_types=1);

namespace Tests\Unit\Messages\Events\Commands;

use App\Messages\Events\Commands\RebuildEventUploadThumbnail;
use App\Models\EventUpload;
use App\Services\EventImageUploadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use Throwable;

class RebuildEventUploadThumbnailTest extends TestCase
{
    use RefreshDatabase;

    private const ORIGINAL = 'uploads/events/1/originals/photo.jpg';

    private const OLD_THUMBNAIL = 'uploads/events/1/thumbnails/photo.png';

    public function test_handle_replaces_the_thumbnail_with_a_sharper_one(): void
    {
        $disk = Storage::fake('public');
        $disk->put(self::ORIGINAL, UploadedFile::fake()->image('photo.jpg', 900, 1200)->getContent());
        $disk->put(self::OLD_THUMBNAIL, 'old');
        $upload = $this->createUpload();
        $updated_at = $upload->updated_at;
        $this->travel(1)->days();

        $subject = new RebuildEventUploadThumbnail($upload);
        $subject->handle(new EventImageUploadService);

        $upload->refresh();
        [$width, $height] = getimagesizefromstring($disk->get($upload->image_path_sm));
        $this->assertSame([640, 640], [$width, $height]);
        $this->assertEquals($updated_at, $upload->updated_at);
        $disk->assertMissing(self::OLD_THUMBNAIL);
        $disk->assertExists(self::ORIGINAL);
    }

    public function test_handle_keeps_the_old_thumbnail_when_the_photo_is_unreadable(): void
    {
        $disk = Storage::fake('public');
        $disk->put(self::ORIGINAL, 'not an image');
        $disk->put(self::OLD_THUMBNAIL, 'old');
        $upload = $this->createUpload();

        try
        {
            (new RebuildEventUploadThumbnail($upload))->handle(new EventImageUploadService);
            $this->fail('An unreadable photo should not pass silently.');
        }
        catch (Throwable $e)
        {
            $this->assertStringContainsString('decode', $e->getMessage());
        }

        $this->assertSame(self::OLD_THUMBNAIL, $upload->refresh()->image_path_sm);
        $disk->assertExists(self::OLD_THUMBNAIL);
    }

    private function createUpload(): EventUpload
    {
        return EventUpload::factory()->create([
            EventUpload::IMAGE_PATH_LG => self::ORIGINAL,
            EventUpload::IMAGE_PATH_SM => self::OLD_THUMBNAIL,
        ]);
    }
}
