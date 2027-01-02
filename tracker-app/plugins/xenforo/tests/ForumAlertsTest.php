<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Tests;

use App\Models\OauthLogin;
use App\Models\Trooper;
use App\Plugins\PluginManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use TroopTracker\Plugins\Xenforo\Support\ForumAlerts;

/**
 * @see ForumAlerts
 */
class ForumAlertsTest extends TestCase
{
    use RefreshDatabase;
    use UsesXenforoPlugin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enableXenforo();
        config([
            'plugins.xenforo.base_url' => 'https://xf.test',
            'plugins.xenforo.api_key' => 'key-1',
            'plugins.xenforo.bell_alerts' => true,
        ]);
    }

    public function test_forum_alerts_are_on_until_the_setting_is_turned_off(): void
    {
        $this->assertTrue(app(PluginManager::class)->settings('xenforo')['bell_alerts']);
    }

    private function linkedTrooper(): Trooper
    {
        $trooper = Trooper::factory()->asActive()->withVerifiedEmail()->create();
        OauthLogin::factory()->forTrooper($trooper)->forProvider('xenforo')->create([
            OauthLogin::PROVIDER_ID => '77',
        ]);

        return $trooper;
    }

    private function fakeAlerts(): void
    {
        Http::fake(['https://xf.test/api/alerts*' => Http::response([
            'alerts' => [
                ['alert_text' => '<b>Vader</b> replied to your thread Parade.', 'alert_url' => 'https://xf.test/posts/9/'],
            ],
            'pagination' => ['total' => 4],
        ])]);
    }

    public function test_the_bell_counts_and_lists_unviewed_forum_alerts_read_as_the_trooper(): void
    {
        $this->fakeAlerts();
        $trooper = $this->linkedTrooper();

        $response = $this->actingAs($trooper)->get(route('faq'));

        $response->assertOk()
            ->assertSeeText('Forum alerts')
            ->assertSeeText('Vader replied to your thread Parade.')
            ->assertSee('https://xf.test/posts/9/', false)
            ->assertSee('https://xf.test/account/alerts', false);
        Http::assertSent(fn ($request): bool => $request->hasHeader('XF-Api-User', '77')
            && str_contains($request->url(), 'unviewed=1'));
        $this->assertSame(4, app(ForumAlerts::class)->for($trooper)['count']);
    }

    public function test_forum_alerts_are_asked_for_at_most_every_two_minutes(): void
    {
        $this->fakeAlerts();
        $trooper = $this->linkedTrooper();

        app(ForumAlerts::class)->for($trooper);
        (new ForumAlerts(app(\TroopTracker\Plugins\Xenforo\Services\XenforoService::class)))->for($trooper);

        Http::assertSentCount(1);
    }

    public function test_the_bell_leaves_forum_alerts_out_when_the_setting_is_off_or_the_forum_is_down(): void
    {
        $trooper = $this->linkedTrooper();

        config(['plugins.xenforo.bell_alerts' => false]);
        Http::fake();
        $this->assertSame(0, app(ForumAlerts::class)->for($trooper)['count']);
        Http::assertNothingSent();

        config(['plugins.xenforo.bell_alerts' => true]);
        Http::fake(['https://xf.test/api/alerts*' => Http::response([], 500)]);
        $this->assertSame(0, (new ForumAlerts(app(\TroopTracker\Plugins\Xenforo\Services\XenforoService::class)))->for($trooper)['count']);
    }

    public function test_forum_alerts_in_the_bell_are_on_unless_turned_off(): void
    {
        $defaults = require base_path('plugins/xenforo/config/config.php');

        $this->assertTrue($defaults['bell_alerts']);
    }
}
