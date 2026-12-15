<?php

declare(strict_types=1);

namespace Tests\Unit\Messages\Costumes\Queries;

use App\Messages\Costumes\Queries\GetFaceCharacters;
use App\Models\Costume;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GetFaceCharactersTest extends TestCase
{
    use RefreshDatabase;

    public function test_handle_lists_each_character_once_in_alphabetical_order(): void
    {
        Costume::factory()->withFaceCharacter('Darth Vader')->create();
        Costume::factory()->withFaceCharacter('Boba Fett')->create();
        Costume::factory()->withFaceCharacter('Darth Vader')->create();
        Costume::factory()->create();

        $subject = new GetFaceCharacters();

        $this->assertSame(['Boba Fett', 'Darth Vader'], $subject->handle());
    }
}
