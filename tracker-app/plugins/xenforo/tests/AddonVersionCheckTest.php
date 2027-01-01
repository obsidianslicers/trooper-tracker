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

    public function test_get_cached_addon_version_asks_the_forum_once_an_hour(): void
    {
        Http::fake(['https://xf.test/api/trooper-api/version' => Http::response(['version' => '1.3.0'])]);

        $subject = new XenforoService;

        $this->assertSame('1.3.0', $subject->get_cached_addon_version());
        $this->assertSame('1.3.0', $subject->get_cached_addon_version());
        Http::assertSentCount(1);
    }

    public function test_get_cached_addon_version_remembers_a_forum_without_the_endpoint(): void
    {
        Http::fake(['https://xf.test/api/trooper-api/version' => Http::response([], 404)]);

        $subject = new XenforoService;

        $this->assertNull($subject->get_cached_addon_version());
        $this->assertNull($subject->get_cached_addon_version());
        Http::assertSentCount(1);
    }
}
