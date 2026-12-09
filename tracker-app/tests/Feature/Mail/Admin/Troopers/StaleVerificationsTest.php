<?php

declare(strict_types=1);

namespace Tests\Feature\Mail\Admin\Troopers;

use App\Mail\Admin\Troopers\StaleVerifications;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaleVerificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_envelope_contains_expected_subject(): void
    {
        config(['mail.prefix' => '[TEST]']);

        $this->assertSame('[TEST] Troop Verifications Waiting', (new StaleVerifications(3))->envelope()->subject);
    }

    public function test_body_counts_the_waiting_verifications(): void
    {
        $html = (new StaleVerifications(3))->render();

        $this->assertStringContainsString('3 troop verifications have', $html);
        $this->assertStringContainsString(route('admin.troopers.troop-verifications.index'), $html);
    }

    public function test_body_uses_the_singular_for_one(): void
    {
        $this->assertStringContainsString('1 troop verification has', (new StaleVerifications(1))->render());
    }
}
