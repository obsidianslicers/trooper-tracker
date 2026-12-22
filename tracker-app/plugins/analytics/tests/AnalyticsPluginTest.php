<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Analytics\Tests;

use App\Enums\SystemCheckStatus;
use App\Models\Trooper;
use App\Plugins\PluginManager;
use App\Plugins\PluginSystemChecks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AnalyticsPluginTest extends TestCase
{
    use RefreshDatabase;

    private const POSTHOG_KEY = 'phc_testtoken123';

    private const CLARITY_ID = 'abc123xyz';

    private PluginManager $plugins;

    protected function setUp(): void
    {
        parent::setUp();

        $this->plugins = app(PluginManager::class);
    }

    public function test_pages_load_nothing_until_a_service_is_set(): void
    {
        $this->enableAnalytics();

        $this->get(route('auth.login'))
            ->assertOk()
            ->assertDontSee('TrackerAnalytics', false);
    }

    public function test_posthog_loads_with_its_token_and_host(): void
    {
        $this->enableAnalytics(['posthog_key' => self::POSTHOG_KEY]);

        $this->get(route('auth.login'))
            ->assertOk()
            ->assertSee('window.TrackerAnalytics =', false)
            ->assertSee('posthog.init(', false)
            ->assertSee(self::POSTHOG_KEY, false)
            ->assertSee('https:\/\/us.i.posthog.com', false)
            ->assertDontSee('clarity.ms', false);
    }

    public function test_actions_core_announces_go_to_the_services(): void
    {
        $this->enableAnalytics(['posthog_key' => self::POSTHOG_KEY]);

        $this->get(route('auth.login'))
            ->assertOk()
            ->assertSee("window.addEventListener('tracker:action'", false)
            ->assertSee('analytics.track(event.detail.name, event.detail.properties)', false);
    }

    public function test_clarity_loads_with_its_project_id(): void
    {
        $this->enableAnalytics(['clarity_project_id' => self::CLARITY_ID]);

        $this->get(route('auth.login'))
            ->assertOk()
            ->assertSee('https://www.clarity.ms/tag/', false)
            ->assertSee(self::CLARITY_ID, false)
            ->assertDontSee('posthog.init(', false);
    }

    public function test_both_services_load_behind_one_interface(): void
    {
        $this->enableAnalytics([
            'posthog_key' => self::POSTHOG_KEY,
            'clarity_project_id' => self::CLARITY_ID,
        ]);

        $content = $this->get(route('auth.login'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($content, 'window.TrackerAnalytics ='));
        $this->assertSame(2, substr_count($content, 'analytics.use('));
    }

    public function test_the_services_fall_back_to_the_env_settings(): void
    {
        config([
            'plugins.analytics.posthog_key' => self::POSTHOG_KEY,
            'plugins.analytics.posthog_host' => 'https://eu.i.posthog.com/',
            'plugins.analytics.clarity_project_id' => self::CLARITY_ID,
        ]);
        $this->enableAnalytics();

        $this->get(route('auth.login'))
            ->assertOk()
            ->assertSee(self::POSTHOG_KEY, false)
            ->assertSee("'https:\/\/eu.i.posthog.com'", false)
            ->assertSee(self::CLARITY_ID, false);
    }

    public function test_a_signed_in_trooper_is_sent_as_their_id_and_role_only(): void
    {
        $trooper = Trooper::factory()->asMember()->withVerifiedEmail()->create();
        $this->enableAnalytics(['posthog_key' => self::POSTHOG_KEY]);

        $options = $this->pageOptions($this->actingAs($trooper)->get(route('account.index')));

        $this->assertSame(['id' => (string) $trooper->id, 'role' => 'member'], $options['member']);
        $this->assertTrue($options['identify']);
        $this->assertTrue($options['maskText']);
        $this->assertContains('search_term', $options['maskUrlParameters']);
    }

    public function test_nobody_is_identified_when_linking_visits_is_off(): void
    {
        $trooper = Trooper::factory()->asMember()->withVerifiedEmail()->create();
        $this->enableAnalytics([
            'posthog_key' => self::POSTHOG_KEY,
            'identify_members' => false,
            'mask_text' => false,
        ]);

        $options = $this->pageOptions($this->actingAs($trooper)->get(route('account.index')));

        $this->assertNull($options['member']);
        $this->assertFalse($options['identify']);
        $this->assertFalse($options['maskText']);
    }

    public function test_nobody_is_identified_when_signed_out(): void
    {
        $this->enableAnalytics(['clarity_project_id' => self::CLARITY_ID]);

        $options = $this->pageOptions($this->get(route('auth.login')));

        $this->assertNull($options['member']);
        $this->assertTrue($options['identify']);
    }

    public function test_system_check_reports_whether_a_service_is_set(): void
    {
        $this->enableAnalytics();
        $this->assertSame(SystemCheckStatus::WARN, $this->systemCheck());

        $this->plugins->updateSettings('analytics', [
            'clarity_project_id' => self::CLARITY_ID,
            'mask_text' => true,
            'identify_members' => true,
        ]);
        $this->assertSame(SystemCheckStatus::PASS, $this->systemCheck());
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function enableAnalytics(array $settings = []): void
    {
        //  saved first: the plugin reads them when it boots, as each request does
        //  (updateSettings() turns an unlisted boolean off, so the defaults are given here)
        $this->plugins->updateSettings('analytics', $settings + ['mask_text' => true, 'identify_members' => true]);
        $this->plugins->enable('analytics');
        $this->plugins->load($this->plugins->findOrFail('analytics'));
    }

    /**
     * window.TrackerAnalytics.options, as the page gives it to the services.
     *
     * @return array<string, mixed>
     */
    private function pageOptions(TestResponse $response): array
    {
        $response->assertOk();
        $found = preg_match("/options: JSON\\.parse\\('(.*?)'\\)/", (string) $response->getContent(), $match);
        $this->assertSame(1, $found, 'The page has no TrackerAnalytics options.');

        return json_decode((string) json_decode('"'.$match[1].'"'), true, flags: JSON_THROW_ON_ERROR);
    }

    private function systemCheck(): SystemCheckStatus
    {
        return app(PluginSystemChecks::class)->run()->keyBy('label')['Analytics service']->status;
    }
}
