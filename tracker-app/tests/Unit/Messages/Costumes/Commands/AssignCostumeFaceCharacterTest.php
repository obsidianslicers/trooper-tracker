<?php

declare(strict_types=1);

namespace Tests\Unit\Messages\Costumes\Commands;

use App\Messages\Costumes\Commands\AssignCostumeFaceCharacter;
use App\Models\Costume;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssignCostumeFaceCharacterTest extends TestCase
{
    use RefreshDatabase;

    public function test_handle_tags_every_costume_given_and_no_other(): void
    {
        $anh = Costume::factory()->create();
        $esb = Costume::factory()->create();
        $droid = Costume::factory()->create();

        $subject = new AssignCostumeFaceCharacter([$anh->id, $esb->id], 'Darth Vader');
        $count = $subject->handle();

        $this->assertSame(2, $count);
        $this->assertSame('Darth Vader', $anh->fresh()->face_character);
        $this->assertSame('Darth Vader', $esb->fresh()->face_character);
        $this->assertNull($droid->fresh()->face_character);
    }

    public function test_handle_clears_the_tag_when_given_no_character(): void
    {
        $costume = Costume::factory()->withFaceCharacter('Darth Vader')->create();

        (new AssignCostumeFaceCharacter([$costume->id], null))->handle();

        $this->assertNull($costume->fresh()->face_character);
    }
}
