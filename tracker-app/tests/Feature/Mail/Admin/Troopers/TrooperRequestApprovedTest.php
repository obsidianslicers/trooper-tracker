<?php

declare(strict_types=1);

namespace Tests\Feature\Mail\Admin\Troopers;

use App\Mail\Admin\Troopers\TrooperRequestApproved;
use App\Models\Organization;
use App\Models\Trooper;
use App\Models\TrooperRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrooperRequestApprovedTest extends TestCase
{
    use RefreshDatabase;

    public function test_subject_names_the_club(): void
    {
        config(['mail.prefix' => '[TEST]']);
        $organization = Organization::factory()->create(['name' => 'Rebel Legion']);
        $trooper_request = TrooperRequest::factory()->forOrganization($organization)->asApproved()->create();

        $mail = new TrooperRequestApproved($trooper_request);

        $this->assertSame('[TEST] Join Request Approved — Rebel Legion', $mail->envelope()->subject);
        $this->assertSame([], $mail->attachments());
    }

    public function test_body_greets_the_trooper_and_links_their_account(): void
    {
        $trooper = Trooper::factory()->withDisplayName('TK-1138')->create();
        $organization = Organization::factory()->create(['name' => 'Rebel Legion']);
        $trooper_request = TrooperRequest::factory()
            ->forTrooper($trooper)
            ->forOrganization($organization)
            ->asApproved()
            ->create();

        $html = (new TrooperRequestApproved($trooper_request))->render();

        $this->assertStringContainsString('TK-1138', $html);
        $this->assertStringContainsString('Rebel Legion', $html);
        $this->assertStringContainsString('approved', $html);
        $this->assertStringContainsString(route('account.index'), $html);
    }
}
