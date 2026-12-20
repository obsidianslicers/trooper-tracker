<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Account\Commands;

use App\Models\Trooper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ConfirmDetailsControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_imported_trooper_is_asked_to_check_their_details_until_they_confirm(): void
    {
        $trooper = Trooper::factory()->asMember()->withSetupIncomplete()->create();

        $this->actingAs($trooper)->get(route('account.index'))
            ->assertInertia(fn (Assert $page): Assert => $page->where('needs_details_check', true));

        $this->actingAs($trooper)->post(route('account.confirm-details'))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page->component('account/Index'));

        $this->actingAs($trooper->refresh())->get(route('account.index'))
            ->assertInertia(fn (Assert $page): Assert => $page->where('needs_details_check', false));
    }

    public function test_the_rest_of_the_tracker_is_open_before_they_confirm(): void
    {
        $trooper = Trooper::factory()->asMember()->withSetupIncomplete()->create([Trooper::EMAIL_VERIFIED_AT => now()]);

        $this->actingAs($trooper)->get(route('events.list'))->assertOk();
    }

    public function test_confirming_again_keeps_the_first_date(): void
    {
        $this->travelTo('2026-12-01 12:00');
        $trooper = Trooper::factory()->asMember()->create([Trooper::SETUP_COMPLETED_AT => now()]);

        $this->travelTo('2026-12-18 12:00');
        $this->actingAs($trooper)->post(route('account.confirm-details'))->assertOk();

        $this->assertSame('2026-12-01', $trooper->refresh()->setup_completed_at->toDateString());
    }

    public function test_a_guest_is_sent_to_login(): void
    {
        $this->post(route('account.confirm-details'))->assertRedirect(route('auth.login'));
    }
}
