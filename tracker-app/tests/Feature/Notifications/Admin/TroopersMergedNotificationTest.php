<?php

declare(strict_types=1);

namespace Tests\Feature\Notifications\Admin;

use App\Mail\Admin\Troopers\TroopersMerged;
use App\Models\Trooper;
use App\Notifications\Admin\TroopersMergedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TroopersMergedNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_mail_goes_to_the_notifiable(): void
    {
        $owner = Trooper::factory()->asSystemOwner()->withEmail('owner@example.com')->create();
        $subject = new TroopersMergedNotification(Trooper::factory()->create(), Trooper::factory()->create());

        $mail = $subject->toMail($owner);

        $this->assertInstanceOf(TroopersMerged::class, $mail);
        $this->assertTrue($mail->hasTo('owner@example.com'));
    }

    public function test_push_text_names_both_troopers_and_links_the_kept_one(): void
    {
        $source = Trooper::factory()->withLegalName('Ben Kenobi')->create();
        $target = Trooper::factory()->withLegalName('Obi-Wan Kenobi')->create();
        $subject = new TroopersMergedNotification($source, $target);

        $payload = $subject->toFcm(Trooper::factory()->asSystemOwner()->create());

        $this->assertSame([
            'title' => 'Troopers Merged',
            'body' => "Ben Kenobi (#{$source->id}) was merged into Obi-Wan Kenobi (#{$target->id}).",
            'url' => "/admin/troopers/{$target->id}",
        ], $payload);
    }
}
