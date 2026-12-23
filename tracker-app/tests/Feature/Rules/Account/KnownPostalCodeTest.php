<?php

declare(strict_types=1);

namespace Tests\Feature\Rules\Account;

use App\Models\PostalCode;
use App\Rules\Account\KnownPostalCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class KnownPostalCodeTest extends TestCase
{
    use RefreshDatabase;

    public function test_passes_a_code_in_the_list_for_its_country(): void
    {
        PostalCode::factory()->at('US', '33602', 27.95, -82.46)->create();

        $this->assertTrue($this->validate('US', '33602')->passes());
    }

    public function test_fails_a_code_not_in_the_list(): void
    {
        PostalCode::factory()->at('DE', '33602', 52.02, 8.53)->create();

        $validator = $this->validate('US', '33602');

        $this->assertTrue($validator->fails());
        $this->assertStringContainsString('couldn\'t find that postal code', $validator->errors()->first('code'));
    }

    public function test_leaves_a_missing_country_to_the_country_rule(): void
    {
        $this->assertTrue($this->validate(null, '33602')->passes());
    }

    private function validate(?string $country, string $code): \Illuminate\Validation\Validator
    {
        return Validator::make(['code' => $code], ['code' => [new KnownPostalCode($country)]]);
    }
}
