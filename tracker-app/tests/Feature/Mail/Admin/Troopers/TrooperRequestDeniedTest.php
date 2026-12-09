<?php

declare(strict_types=1);

namespace Tests\Feature\Mail\Admin\Troopers;

use App\Mail\Admin\Troopers\TrooperRequestDenied;
use App\Models\Organization;
use App\Models\Trooper;
use App\Models\TrooperRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrooperRequestDeniedTest extends TestCase
{
    use RefreshDatabase;

    public function test_subject_names_the_club(): void
    {
        config(['mail.prefix' => '[TEST]']);
        $organization = Organization::factory()->create(['name' => 'Rebel Legion']);
        $trooper_request = TrooperRequest::factory()->forOrganization($organization)->asDenied()->create();

        $mail = new TrooperRequestDenied($trooper_request);

        $this->assertSame('[TEST] Join Request Not Approved — Rebel Legion', $mail->envelope()->subject);
        $this->assertSame([], $mail->attachments());
    }

    public function test_body_quotes_the_reviewers_reason(): void
    {
        $trooper = Trooper::factory()->withDisplayName('TK-1138')->create();
        $organization = Organization::factory()->create(['name' => 'Rebel Legion']);
        $trooper_request = TrooperRequest::factory()
            ->forTrooper($trooper)
            ->forOrganization($organization)
            ->asDenied(reason: 'Please add your Legion ID.')
            ->create();

        $html = (new TrooperRequestDenied($trooper_request))->render();

        $this->assertStringContainsString('TK-1138', $html);
        $this->assertStringContainsString('Rebel Legion', $html);
        $this->assertStringContainsString('The reviewer provided the following feedback:', $html);
        $this->assertStringContainsString('Please add your Legion ID.', $html);
        $this->assertStringContainsString(route('account.index'), $html);
    }

    public function test_body_leaves_out_the_feedback_block_without_a_reason(): void
    {
        $trooper_request = TrooperRequest::factory()->asDenied()->create();

        $html = (new TrooperRequestDenied($trooper_request))->render();

        $this->assertStringContainsString('was not approved', $html);
        $this->assertStringNotContainsString('The reviewer provided the following feedback:', $html);
    }
}
