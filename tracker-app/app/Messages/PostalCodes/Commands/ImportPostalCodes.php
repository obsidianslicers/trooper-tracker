<?php

declare(strict_types=1);

namespace App\Messages\PostalCodes\Commands;

use App\Models\PostalCode;
use Hyperdrive\Message;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use ZipArchive;

/**
 * Replaces one country's postal codes with GeoNames' list (CC BY 4.0): one row per code, at the
 * average of the places GeoNames lists for it. Returns how many codes were saved.
 *
 * @method static int call(string $country_code)
 */
final class ImportPostalCodes extends Message
{
    private const CHUNK = 1000;

    public function __construct(private readonly string $country_code) {}

    public function handle(): int
    {
        $country = strtoupper($this->country_code);
        $positions = $this->parse($this->download($country));

        if ($positions === [])
        {
            throw new RuntimeException("GeoNames has no postal codes for {$country}.");
        }

        DB::transaction(function () use ($country, $positions): void
        {
            PostalCode::where(PostalCode::COUNTRY_CODE, $country)->delete();

            foreach (array_chunk($this->rows($country, $positions), self::CHUNK) as $chunk)
            {
                PostalCode::insert($chunk);
            }
        });

        return count($positions);
    }

    private function download(string $country): string
    {
        $path = tempnam(sys_get_temp_dir(), 'postal-codes-');
        $url = rtrim((string) config('tracker.postal_code_source'), '/')."/{$country}.zip";

        try
        {
            Http::timeout(120)->sink($path)->get($url)->throw();

            return $this->readZip($path, "{$country}.txt");
        }
        finally
        {
            @unlink($path);
        }
    }

    private function readZip(string $path, string $name): string
    {
        $zip = new ZipArchive;

        if ($zip->open($path) !== true)
        {
            throw new RuntimeException('The postal code download is not a ZIP file.');
        }

        $contents = $zip->getFromName($name);
        $zip->close();

        if ($contents === false)
        {
            throw new RuntimeException("The postal code download has no {$name}.");
        }

        return $contents;
    }

    /**
     * GeoNames' tab-separated columns: country, postal code, place names and codes, then latitude
     * (10th) and longitude (11th).
     *
     * @return array<string, array{float, float, int}> Sum of latitudes, of longitudes, and places, by code
     */
    private function parse(string $contents): array
    {
        $positions = [];

        foreach (preg_split('/\R/', $contents) ?: [] as $line)
        {
            $columns = explode("\t", $line);

            if (count($columns) < 11 || !is_numeric($columns[9]) || !is_numeric($columns[10]))
            {
                continue;
            }

            $code = PostalCode::normalize($columns[1]);
            [$lat, $lng, $places] = $positions[$code] ?? [0.0, 0.0, 0];
            $positions[$code] = [$lat + (float) $columns[9], $lng + (float) $columns[10], $places + 1];
        }

        return $positions;
    }

    /**
     * @param  array<string, array{float, float, int}>  $positions
     * @return list<array<string, mixed>>
     */
    private function rows(string $country, array $positions): array
    {
        $now = now();
        $rows = [];

        foreach ($positions as $code => [$lat, $lng, $places])
        {
            $rows[] = [
                PostalCode::COUNTRY_CODE => $country,
                PostalCode::POSTAL_CODE => (string) $code,
                PostalCode::LATITUDE => round($lat / $places, 7),
                PostalCode::LONGITUDE => round($lng / $places, 7),
                PostalCode::CREATED_AT => $now,
                PostalCode::UPDATED_AT => $now,
            ];
        }

        return $rows;
    }
}
