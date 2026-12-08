<?php

declare(strict_types=1);

namespace Tests\Feature\Mail\Admin\Troopers;

use App\Mail\Admin\Troopers\TroopersMerged;
use App\Models\Trooper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TroopersMergedTest extends TestCase
{
    use RefreshDatabase;

    public function test_envelope_contains_expected_subject(): void
    {
        config(['mail.prefix' => '[TEST]']);

        $mail = new TroopersMerged(Trooper::factory()->create(), Trooper::factory()->create());

        $this->assertSame('[TEST] Troopers Merged', $mail->envelope()->subject);
        $this->assertSame([], $mail->attachments());
    }

    public function test_body_lists_both_troopers(): void
    {
        $source = Trooper::factory()
            ->withLegalName('Ben Kenobi')
            ->withDisplayName('Old Ben')
            ->withEmail('ben@example.com')
            ->create();
        $target = Trooper::factory()
            ->withLegalName('Obi-Wan Kenobi')
            ->withDisplayName('Obi-Wan')
            ->withEmail('obiwan@example.com')
            ->create();

        $html = (new TroopersMerged($source, $target))->render();

        $this->assertStringContainsString("Source Trooper: Ben Kenobi (#{$source->id})", $html);
        $this->assertStringContainsString("Target Trooper: Obi-Wan Kenobi (#{$target->id})", $html);
        $this->assertStringContainsString('Old Ben', $html);
        $this->assertStringContainsString('ben@example.com', $html);
        $this->assertStringContainsString('obiwan@example.com', $html);
    }
}
