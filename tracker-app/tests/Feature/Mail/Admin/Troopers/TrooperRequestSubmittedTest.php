<?php

declare(strict_types=1);

namespace Tests\Feature\Mail\Admin\Troopers;

use App\Mail\Admin\Troopers\TrooperRequestSubmitted;
use App\Models\Organization;
use App\Models\Trooper;
use App\Models\TrooperRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrooperRequestSubmittedTest extends TestCase
{
    use RefreshDatabase;

    public function test_envelope_contains_expected_subject(): void
    {
        config(['mail.prefix' => '[TEST]']);

        $mail = new TrooperRequestSubmitted(TrooperRequest::factory()->create());

        $this->assertSame('[TEST] Club Join Request Submitted', $mail->envelope()->subject);
        $this->assertSame([], $mail->attachments());
    }

    public function test_body_names_the_trooper_and_club_and_links_approvals(): void
    {
        $trooper = Trooper::factory()->withDisplayName('TK-1138')->create();
        $organization = Organization::factory()->create(['name' => 'Rebel Legion']);
        $trooper_request = TrooperRequest::factory()
            ->forTrooper($trooper)
            ->forOrganization($organization)
            ->withIdentifier('RL-4242')
            ->create();

        $html = (new TrooperRequestSubmitted($trooper_request))->render();

        $this->assertStringContainsString('TK-1138', $html);
        $this->assertStringContainsString('Rebel Legion', $html);
        $this->assertStringContainsString('Their submitted identifier is: <strong>RL-4242</strong>', $html);
        $this->assertStringContainsString(route('admin.troopers.approvals.index'), $html);
    }

    public function test_body_skips_an_identifier_that_matches_the_display_name(): void
    {
        $trooper = Trooper::factory()->withDisplayName('TK-1138')->create();
        $trooper_request = TrooperRequest::factory()
            ->forTrooper($trooper)
            ->withIdentifier('TK-1138')
            ->create();

        $html = (new TrooperRequestSubmitted($trooper_request))->render();

        $this->assertStringNotContainsString('Their submitted identifier is', $html);
    }
}
