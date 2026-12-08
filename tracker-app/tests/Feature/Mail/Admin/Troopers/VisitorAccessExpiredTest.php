<?php

declare(strict_types=1);

namespace Tests\Feature\Mail\Admin\Troopers;

use App\Mail\Admin\Troopers\VisitorAccessExpired;
use App\Models\Trooper;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisitorAccessExpiredTest extends TestCase
{
    use RefreshDatabase;

    public function test_envelope_contains_expected_subject(): void
    {
        config(['mail.prefix' => '[TEST]']);

        $mail = new VisitorAccessExpired(Trooper::factory()->asVisitor()->create());

        $this->assertSame('[TEST] Your Visitor Access Has Expired', $mail->envelope()->subject);
        $this->assertSame([], $mail->attachments());
    }

    public function test_body_gives_the_expiry_date_and_links_the_renewal_form(): void
    {
        $trooper = Trooper::factory()
            ->asVisitor()
            ->withDisplayName('TK-1138')
            ->create([Trooper::VISITOR_EXPIRES_AT => Carbon::parse('2026-06-15 12:00:00')]);

        $html = (new VisitorAccessExpired($trooper))->render();

        $this->assertStringContainsString('TK-1138', $html);
        $this->assertStringContainsString('June 15, 2026', $html);
        $this->assertStringContainsString(route('account.renew-visitor'), $html);
    }
}
