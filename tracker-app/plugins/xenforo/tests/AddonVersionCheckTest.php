<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Tests;

use App\Enums\SystemCheckStatus;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use TroopTracker\Plugins\Xenforo\Services\XenforoService;
use TroopTracker\Plugins\Xenforo\Support\AddonVersionCheck;

/**
 * @see AddonVersionCheck
 */
class AddonVersionCheckTest extends TestCase
{
    use UsesXenforoPlugin;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'plugins.xenforo.base_url' => 'https://xf.test',
            'plugins.xenforo.api_key' => 'key-1',
        ]);
    }

    public function test_invoke_passes_when_the_forum_runs_1_3_0_or_newer(): void
    {
        Http::fake(['https://xf.test/api/trooper-api/version' => Http::response(['version' => '1.3.0'])]);

        $subject = new AddonVersionCheck(new XenforoService);
        $result = $subject();

        $this->assertSame(SystemCheckStatus::PASS, $result->status);
        $this->assertSame('The forum runs add-on 1.3.0.', $result->detail);
    }

    public function test_invoke_warns_when_the_forum_runs_an_older_add_on(): void
    {
        Http::fake(['https://xf.test/api/trooper-api/version' => Http::response(['version' => '1.2.9'])]);

        $subject = new AddonVersionCheck(new XenforoService);

        $this->assertSame(SystemCheckStatus::WARN, $subject()->status);
    }

    public function test_invoke_warns_when_the_forum_has_no_version_endpoint(): void
    {
        Http::fake(['https://xf.test/api/trooper-api/version' => Http::response(['errors' => []], 404)]);

        $subject = new AddonVersionCheck(new XenforoService);
        $result = $subject();

        $this->assertSame(SystemCheckStatus::WARN, $result->status);
        $this->assertStringContainsString('1.2.1 or older', (string) $result->detail);
    }

    public function test_get_addon_version_sends_the_api_key(): void
    {
        Http::fake(['https://xf.test/api/trooper-api/version' => Http::response(['version' => '1.3.0'])]);

        $this->assertSame('1.3.0', (new XenforoService)->get_addon_version());

        Http::assertSent(fn ($request): bool => $request->header('XF-Api-Key')[0] === 'key-1');
    }

    public function test_forum_shows_live_event_box_on_1_3_0_with_both_read_keys_set(): void
    {
        config(['plugins.xenforo.forum_key' => 'read-key']);
        Http::fake(['https://xf.test/api/trooper-api/version' => Http::response(['version' => '1.3.0', 'event_box' => true])]);

        $subject = new XenforoService;

        $this->assertTrue($subject->forum_shows_live_event_box());
        $this->assertTrue($subject->forum_shows_live_event_box());
        Http::assertSentCount(1);
    }

    public function test_forum_shows_no_event_box_without_the_forums_read_key(): void
    {
        config(['plugins.xenforo.forum_key' => 'read-key']);
        Http::fake(['https://xf.test/api/trooper-api/version' => Http::response(['version' => '1.3.0', 'event_box' => false])]);

        $this->assertFalse((new XenforoService)->forum_shows_live_event_box());
    }

    public function test_forum_shows_no_event_box_on_an_older_add_on(): void
    {
        config(['plugins.xenforo.forum_key' => 'read-key']);
        Http::fake(['https://xf.test/api/trooper-api/version' => Http::response([], 404)]);

        $subject = new XenforoService;

        $this->assertFalse($subject->forum_shows_live_event_box());
        $this->assertFalse($subject->forum_shows_live_event_box());
        Http::assertSentCount(1);
    }

    public function test_forum_shows_no_event_box_without_this_trackers_read_key(): void
    {
        config(['plugins.xenforo.forum_key' => null]);
        Http::fake();

        $this->assertFalse((new XenforoService)->forum_shows_live_event_box());
        Http::assertNothingSent();
    }
}
