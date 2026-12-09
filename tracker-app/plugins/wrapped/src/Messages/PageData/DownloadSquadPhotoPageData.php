<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Wrapped\Messages\PageData;

use App\Models\Trooper;
use Hyperdrive\Message;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;
use TroopTracker\Plugins\Wrapped\Messages\Queries\GetTrooperWrapped;

/**
 * A squad member's photo, fetched from the club's site and handed out from ours. The story's
 * video draws it on a canvas, which can't use a picture from a site that doesn't allow it.
 * Only the photos in the trooper's own story are fetched, never a URL from the request.
 *
 * @method static array{content: string, type: string}|null call(Trooper $trooper, int $year, int $member)
 */
final class DownloadSquadPhotoPageData extends Message
{
    private const int MOST_BYTES = 5 * 1024 * 1024;

    public function __construct(
        private readonly Trooper $trooper,
        private readonly int $year,
        private readonly int $member,
    ) {}

    /**
     * @return array{content: string, type: string}|null
     */
    public function handle(): ?array
    {
        $wrapped = GetTrooperWrapped::call(trooper: $this->trooper, year: $this->year);
        $url = $wrapped?->stats['squad'][$this->member]['photo'] ?? null;

        if (!is_string($url) || !Str::startsWith($url, ['https://', 'http://']))
        {
            return null;
        }

        $photo = Cache::remember(
            'wrapped.squad-photo.'.sha1($url),
            now()->addDay(),
            fn (): array => $this->fetch($url) ?? [],
        );

        return $photo === [] ? null : $photo;
    }

    /**
     * @return array{content: string, type: string}|null
     */
    private function fetch(string $url): ?array
    {
        try
        {
            $response = Http::timeout(5)->get($url);
        }
        catch (Throwable)
        {
            return null;
        }

        $type = Str::before((string) $response->header('Content-Type'), ';');

        if (!$response->successful() || !Str::startsWith($type, 'image/')
            || strlen($response->body()) > self::MOST_BYTES)
        {
            return null;
        }

        return ['content' => base64_encode($response->body()), 'type' => $type];
    }
}
