<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Middleware;

use App\Models\Trooper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RedirectPendingTrooperMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    public function test_passes_through_unauthenticated_request(): void
    {
        $response = $this->get(route('account.index'));

        $response->assertRedirect(route('auth.login'));
    }

    public function test_passes_through_active_trooper(): void
    {
        $trooper = Trooper::factory()->asActive()->create();

        $response = $this->actingAs($trooper)->get(route('account.index'));

        $response->assertOk();
    }

    public function test_redirects_pending_trooper_to_pending_page(): void
    {
        $trooper = Trooper::factory()->asPending()->create();

        $response = $this->actingAs($trooper)->get(route('account.index'));

        $response->assertRedirect(route('account.pending'));
    }
}
