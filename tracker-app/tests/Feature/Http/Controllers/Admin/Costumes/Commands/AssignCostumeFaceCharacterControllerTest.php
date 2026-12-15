<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Admin\Costumes\Commands;

use App\Models\Costume;
use App\Models\Trooper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssignCostumeFaceCharacterControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoke_tags_the_ticked_costumes_and_goes_back(): void
    {
        $trooper = Trooper::factory()->asSystemOwner()->create();
        $anh = Costume::factory()->create();
        $esb = Costume::factory()->create();
        $list = route('admin.costumes.index', ['search_term' => 'vader']);

        $response = $this->actingAs($trooper)->from($list)->post(route('admin.costumes.assign-face-character'), [
            'costume_ids' => [$anh->id, $esb->id],
            'face_character' => 'Darth Vader',
        ]);

        $response->assertRedirect($list);
        $response->assertSessionHas('success', 'Set 2 costumes to Darth Vader.');
        $this->assertSame('Darth Vader', $anh->fresh()->face_character);
        $this->assertSame('Darth Vader', $esb->fresh()->face_character);
    }

    public function test_invoke_clears_the_tag_when_the_character_is_blank(): void
    {
        $trooper = Trooper::factory()->asSystemOwner()->create();
        $costume = Costume::factory()->withFaceCharacter('Darth Vader')->create();

        $response = $this->actingAs($trooper)->post(route('admin.costumes.assign-face-character'), [
            'costume_ids' => [$costume->id],
            'face_character' => '',
        ]);

        $response->assertSessionHas('success', 'Cleared the face character of 1 costume.');
        $this->assertNull($costume->fresh()->face_character);
    }

    public function test_invoke_needs_at_least_one_existing_costume(): void
    {
        $trooper = Trooper::factory()->asSystemOwner()->create();

        $this->actingAs($trooper)
            ->post(route('admin.costumes.assign-face-character'), ['costume_ids' => [], 'face_character' => 'X'])
            ->assertSessionHasErrors('costume_ids');
        $this->actingAs($trooper)
            ->post(route('admin.costumes.assign-face-character'), ['costume_ids' => [999999], 'face_character' => 'X'])
            ->assertSessionHasErrors('costume_ids.0');
    }

    public function test_invoke_is_for_command_staff_only(): void
    {
        $member = Trooper::factory()->asMember()->create();
        $costume = Costume::factory()->create();

        $this->actingAs($member)->post(route('admin.costumes.assign-face-character'), [
            'costume_ids' => [$costume->id],
            'face_character' => 'Darth Vader',
        ]);

        $this->assertNull($costume->fresh()->face_character);
    }
}
