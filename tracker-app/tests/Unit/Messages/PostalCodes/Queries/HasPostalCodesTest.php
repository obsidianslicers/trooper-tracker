<?php

declare(strict_types=1);

namespace Tests\Unit\Messages\PostalCodes\Queries;

use App\Messages\PostalCodes\Queries\HasPostalCodes;
use App\Models\PostalCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HasPostalCodesTest extends TestCase
{
    use RefreshDatabase;

    public function test_handle_says_whether_the_country_is_imported(): void
    {
        PostalCode::factory()->at('GB', 'SW1A', 51.50, -0.14)->create();

        $this->assertTrue((new HasPostalCodes('gb'))->handle());
        $this->assertFalse((new HasPostalCodes('IE'))->handle());
    }
}
