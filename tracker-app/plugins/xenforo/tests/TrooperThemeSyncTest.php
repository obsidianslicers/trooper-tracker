<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Tests;

use App\Enums\TrooperTheme;
use App\Models\OauthLogin;
use App\Models\Trooper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use TroopTracker\Plugins\Xenforo\Http\Controllers\ForumApi\UpdateForumTrooperThemeController;
use TroopTracker\Plugins\Xenforo\Http\Middleware\RequireForumKey;
use TroopTracker\Plugins\Xenforo\Observers\TrooperThemeObserver;
use TroopTracker\Plugins\Xenforo\Services\XenforoService;

/**
 * @see TrooperThemeObserver
 * @see UpdateForumTrooperThemeController
 */
class TrooperThemeSyncTest extends TestCase
{
    use RefreshDatabase;
    use UsesXenforoPlugin;

    private const KEY = 'forum-key-123';

    protected function setUp(): void
    {
        parent::setUp();

        $this->enableXenforo();
        $this->withoutDefer();
        config([
            'plugins.xenforo.forum_key' => self::KEY,
            'plugins.xenforo.base_url' => 'https://xf.test',
            'plugins.xenforo.api_key' => 'test-key',
        ]);
    }

    public function test_a_theme_picked_on_the_tracker_sets_the_linked_members_forum_style(): void
    {
        $trooper = $this->linkedTrooper('999');
        $this->partialMock(XenforoService::class, fn ($mock) => $mock
            ->shouldReceive('set_forum_style')->once()->with(999, 'sith')->andReturn(true));

        $trooper->update([Trooper::THEME => TrooperTheme::SITH]);
    }

    public function test_a_trooper_without_a_forum_account_changes_only_the_tracker(): void
    {
        $trooper = Trooper::factory()->create();
        $this->partialMock(XenforoService::class, fn ($mock) => $mock->shouldNotReceive('set_forum_style'));

        $trooper->update([Trooper::THEME => TrooperTheme::SITH]);
    }

    public function test_a_style_picked_on_the_forum_sets_the_tracker_theme_without_sending_it_back(): void
    {
        $trooper = $this->linkedTrooper('999');
        $this->partialMock(XenforoService::class, fn ($mock) => $mock->shouldNotReceive('set_forum_style'));

        $this->post(
            route('webhooks.xenforo-trooper-theme'),
            ['trackerid' => $trooper->id, 'theme' => 'rebel'],
            [RequireForumKey::HEADER => self::KEY, 'Accept' => 'application/json'],
        )->assertNoContent();

        $this->assertSame(TrooperTheme::REBEL, $trooper->fresh()->theme);
    }

    public function test_the_forum_can_only_set_a_real_theme_and_only_with_the_key(): void
    {
        $trooper = Trooper::factory()->create();
        $url = route('webhooks.xenforo-trooper-theme');

        $this->post($url, ['trackerid' => $trooper->id, 'theme' => 'rebel'], ['Accept' => 'application/json'])->assertNotFound();
        $this->post($url, ['trackerid' => $trooper->id, 'theme' => 'ewok'], [RequireForumKey::HEADER => self::KEY, 'Accept' => 'application/json'])
            ->assertUnprocessable();
        $this->post($url, ['trackerid' => 999999, 'theme' => 'rebel'], [RequireForumKey::HEADER => self::KEY, 'Accept' => 'application/json'])
            ->assertUnprocessable();
    }

    public function test_set_forum_style_asks_the_forum_for_the_members_style(): void
    {
        \Illuminate\Support\Facades\Http::fake(['*' => \Illuminate\Support\Facades\Http::response(['success' => true], 200)]);

        $this->assertTrue((new XenforoService)->set_forum_style(999, 'sith'));

        \Illuminate\Support\Facades\Http::assertSent(fn ($request): bool => $request->url() === 'https://xf.test/api/trooper-api/trooper-style'
            && $request->data() === ['user_id' => 999, 'theme' => 'sith']);
    }

    private function linkedTrooper(string $forum_user_id): Trooper
    {
        $trooper = Trooper::factory()->create();
        OauthLogin::factory()->create([
            OauthLogin::TROOPER_ID => $trooper->id,
            OauthLogin::PROVIDER => 'xenforo',
            OauthLogin::PROVIDER_ID => $forum_user_id,
        ]);

        return $trooper;
    }
}
