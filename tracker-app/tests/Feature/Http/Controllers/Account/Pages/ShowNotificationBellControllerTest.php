<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Account\Pages;

use App\Models\Trooper;
use App\Models\TrooperNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShowNotificationBellControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoke_renders_just_the_bell_with_the_latest_notifications(): void
    {
        $trooper = Trooper::factory()->asActive()->create();
        TrooperNotification::factory()->forTrooper($trooper)->asUnread()->create([
            TrooperNotification::DATA => ['title' => 'Costume Approval Request', 'body' => 'TK-1480 added a costume.', 'url' => '/admin'],
        ]);

        $response = $this->actingAs($trooper)->get(route('account.notification-bell'));

        $response->assertOk();
        $response->assertHeader('Cache-Control', 'no-store, private');
        $this->assertStringStartsWith('<li', trim($response->getContent()));
        $response->assertSee('data-notification-bell="'.route('account.notification-bell').'"', false);
        $response->assertSee('Costume Approval Request');
        $response->assertSee('(1 new)');
    }

    public function test_invoke_leaves_last_seen_alone(): void
    {
        $last_seen = now()->subDays(3)->startOfSecond();
        $trooper = Trooper::factory()->asActive()->create([Trooper::LAST_ACTIVE_AT => $last_seen]);

        $this->actingAs($trooper)->get(route('account.notification-bell'))->assertOk();

        $this->assertTrue($trooper->fresh()->last_active_at->equalTo($last_seen));
    }

    public function test_invoke_requires_authentication(): void
    {
        $this->get(route('account.notification-bell'))->assertRedirect(route('auth.login'));
    }
}
