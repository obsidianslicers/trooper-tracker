<?php

declare(strict_types=1);

namespace Tests\Feature\Notifications\Troopers;

use App\Mail\Admin\Troopers\VisitorAccessExpired;
use App\Models\Trooper;
use App\Notifications\Troopers\VisitorAccessExpiredNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisitorAccessExpiredNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_mail_goes_to_the_visitor(): void
    {
        $visitor = Trooper::factory()->asVisitor()->withEmail('visitor@example.com')->create([
            Trooper::VISITOR_EXPIRES_AT => now()->subDay(),
        ]);

        $mail = (new VisitorAccessExpiredNotification)->toMail($visitor);

        $this->assertInstanceOf(VisitorAccessExpired::class, $mail);
        $this->assertTrue($mail->hasTo('visitor@example.com'));
    }

    public function test_push_text_points_to_the_renewal_form(): void
    {
        $payload = (new VisitorAccessExpiredNotification)->toFcm(Trooper::factory()->asVisitor()->create());

        $this->assertSame([
            'title' => 'Visitor Access Expired',
            'body' => 'Your 6-month visitor access has expired. Log in to request renewal.',
            'url' => '/account/visitor/renew',
        ], $payload);
    }
}
