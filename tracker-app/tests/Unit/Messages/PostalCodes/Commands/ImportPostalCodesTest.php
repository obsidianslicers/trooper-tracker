<?php

declare(strict_types=1);

namespace Tests\Unit\Messages\PostalCodes\Commands;

use App\Messages\PostalCodes\Commands\ImportPostalCodes;
use App\Models\PostalCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

class ImportPostalCodesTest extends TestCase
{
    use RefreshDatabase;

    public function test_handle_saves_each_code_once_at_the_average_of_its_places(): void
    {
        $this->fakeGeoNames('GB', [
            "GB\tSW1A\tLondon\tEngland\tENG\t\t\t\t\t51.5000\t-0.1400\t4",
            "GB\tSW1A\tWestminster\tEngland\tENG\t\t\t\t\t51.5020\t-0.1420\t4",
            "GB\tAB10\tAberdeen\tScotland\tSCT\t\t\t\t\t57.1400\t-2.1000\t4",
            'not a row',
        ]);

        $subject = new ImportPostalCodes('gb');
        $count = $subject->handle();

        $this->assertSame(2, $count);
        $london = PostalCode::where(PostalCode::POSTAL_CODE, 'SW1A')->sole();
        $this->assertSame('GB', $london->country_code);
        $this->assertEqualsWithDelta(51.501, $london->latitude, 0.0001);
        $this->assertEqualsWithDelta(-0.141, $london->longitude, 0.0001);
        Http::assertSent(fn ($request) => $request->url() === 'https://download.geonames.org/export/zip/GB.zip');
    }

    public function test_handle_replaces_only_that_countrys_codes(): void
    {
        PostalCode::factory()->at('GB', 'OLD1', 50, 0)->create();
        PostalCode::factory()->at('US', '33602', 27.95, -82.46)->create();
        $this->fakeGeoNames('GB', ["GB\tAB10\tAberdeen\tScotland\tSCT\t\t\t\t\t57.14\t-2.10\t4"]);

        (new ImportPostalCodes('GB'))->handle();

        $this->assertSame(['AB10'], PostalCode::where(PostalCode::COUNTRY_CODE, 'GB')->pluck(PostalCode::POSTAL_CODE)->all());
        $this->assertTrue(PostalCode::where(PostalCode::POSTAL_CODE, '33602')->exists());
    }

    public function test_handle_keeps_what_it_had_when_the_list_is_empty(): void
    {
        PostalCode::factory()->at('GB', 'AB10', 57.14, -2.10)->create();
        $this->fakeGeoNames('GB', []);

        try
        {
            (new ImportPostalCodes('GB'))->handle();
            $this->fail('An empty list should not replace the codes.');
        }
        catch (RuntimeException $e)
        {
            $this->assertStringContainsString('no postal codes for GB', $e->getMessage());
        }

        $this->assertSame(1, PostalCode::count());
    }

    public function test_handle_fails_when_the_download_is_not_a_zip(): void
    {
        Http::fake(['*' => Http::response('<html>Not found</html>', 200)]);

        $this->expectException(RuntimeException::class);

        (new ImportPostalCodes('XX'))->handle();
    }

    /**
     * @param  list<string>  $lines
     */
    private function fakeGeoNames(string $country, array $lines): void
    {
        $path = tempnam(sys_get_temp_dir(), 'geonames-test-');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString("{$country}.txt", implode("\n", $lines));
        $zip->addFromString('readme.txt', 'GeoNames');
        $zip->close();
        $contents = (string) file_get_contents($path);
        unlink($path);

        Http::fake(['*' => Http::response($contents, 200)]);
    }
}
