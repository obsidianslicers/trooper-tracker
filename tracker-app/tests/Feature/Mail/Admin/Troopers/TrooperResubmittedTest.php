<?php

declare(strict_types=1);

namespace Tests\Feature\Mail\Admin\Troopers;

use App\Mail\Admin\Troopers\TrooperResubmitted;
use App\Models\Trooper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrooperResubmittedTest extends TestCase
{
    use RefreshDatabase;

    public function test_envelope_contains_expected_subject(): void
    {
        config(['mail.prefix' => '[TEST]']);

        $mail = new TrooperResubmitted(Trooper::factory()->create());

        $this->assertSame('[TEST] Trooper Resubmitted Application', $mail->envelope()->subject);
        $this->assertSame([], $mail->attachments());
    }

    public function test_body_names_the_trooper_and_links_approvals(): void
    {
        $trooper = Trooper::factory()->withDisplayName('TK-1138')->create();

        $html = (new TrooperResubmitted($trooper))->render();

        $this->assertStringContainsString('TK-1138', $html);
        $this->assertStringContainsString(route('admin.troopers.approvals.index'), $html);
    }
}
