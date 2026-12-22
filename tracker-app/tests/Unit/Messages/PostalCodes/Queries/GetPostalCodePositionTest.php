<?php

declare(strict_types=1);

namespace Tests\Unit\Messages\PostalCodes\Queries;

use App\Messages\PostalCodes\Queries\GetPostalCodePosition;
use App\Models\PostalCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GetPostalCodePositionTest extends TestCase
{
    use RefreshDatabase;

    public function test_handle_finds_the_code_in_its_country(): void
    {
        $tampa = PostalCode::factory()->at('US', '33602', 27.95, -82.46)->create();
        PostalCode::factory()->at('DE', '33602', 52.02, 8.53)->create();

        $result = (new GetPostalCodePosition('us', ' 33602 '))->handle();

        $this->assertTrue($result->is($tampa));
    }

    public function test_handle_falls_back_to_the_first_part_of_a_full_code(): void
    {
        $outward = PostalCode::factory()->at('GB', 'SW1A', 51.50, -0.14)->create();
        $fsa = PostalCode::factory()->at('CA', 'M5V', 43.64, -79.39)->create();

        $this->assertTrue((new GetPostalCodePosition('GB', 'sw1a  1aa'))->handle()->is($outward));
        $this->assertTrue((new GetPostalCodePosition('CA', 'M5V 3L9'))->handle()->is($fsa));
        $this->assertTrue((new GetPostalCodePosition('CA', 'm5v3l9'))->handle()->is($fsa));
        $this->assertTrue((new GetPostalCodePosition('GB', 'SW1A1AA'))->handle()->is($outward));
    }

    public function test_handle_falls_back_from_a_zip_plus_4_to_its_zip(): void
    {
        $chicago = PostalCode::factory()->at('US', '60601', 41.88, -87.62)->create();

        $this->assertTrue((new GetPostalCodePosition('US', '60601-1234'))->handle()->is($chicago));
    }

    public function test_handle_prefers_the_full_code_when_both_are_listed(): void
    {
        PostalCode::factory()->at('GB', 'SW1A', 51.50, -0.14)->create();
        $full = PostalCode::factory()->at('GB', 'SW1A 1AA', 51.501, -0.141)->create();

        $this->assertTrue((new GetPostalCodePosition('GB', 'SW1A 1AA'))->handle()->is($full));
    }

    public function test_handle_returns_null_for_an_unknown_or_blank_code(): void
    {
        PostalCode::factory()->at('US', '33602', 27.95, -82.46)->create();

        $this->assertNull((new GetPostalCodePosition('US', '99999'))->handle());
        $this->assertNull((new GetPostalCodePosition('US', '  '))->handle());
    }
}
