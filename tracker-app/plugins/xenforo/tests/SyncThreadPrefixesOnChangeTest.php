<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Tests;

use App\Messages\Plugins\Commands\UpdatePluginSettings;
use App\Plugins\PluginManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use TroopTracker\Plugins\Xenforo\Jobs\SyncForumThreadPrefixesJob;
use TroopTracker\Plugins\Xenforo\Models\OrganizationForum;

class SyncThreadPrefixesOnChangeTest extends TestCase
{
    use RefreshDatabase;
    use UsesXenforoPlugin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enableXenforo();
        Storage::fake('local');
        Queue::fake();
    }

    public function test_saving_the_settings_checks_the_prefixes_with_the_new_values(): void
    {
        UpdatePluginSettings::call(slug: 'xenforo', settings: [
            'use_prefixes' => true,
            'prefix_open' => '7',
        ]);

        Queue::assertPushed(SyncForumThreadPrefixesJob::class);
        $this->assertTrue(config('plugins.xenforo.use_prefixes'));
        $this->assertSame(7, config('plugins.xenforo.prefixes.open'));
    }

    public function test_setting_an_event_forum_checks_the_prefixes(): void
    {
        $organization = $this->createForumOrganization();
        Queue::assertNotPushed(SyncForumThreadPrefixesJob::class);

        OrganizationForum::store($organization->id, [OrganizationForum::EVENT_FORUM_ID => 42]);

        Queue::assertPushed(SyncForumThreadPrefixesJob::class, fn ($job): bool => $job->relabel);
    }

    public function test_an_emptied_prefix_id_falls_back_to_the_env_and_the_url_is_trimmed(): void
    {
        $plugins = app(PluginManager::class);
        // As loaded from XENFORO_PREFIX_FULL=33, then overwritten at boot by the saved 44
        $plugins->rememberConfig('xenforo', array_replace_recursive(
            config('plugins.xenforo'),
            ['prefixes' => ['full' => '33']],
        ));
        $plugins->updateSettings('xenforo', ['prefix_full' => '44']);
        config(['plugins.xenforo.prefixes.full' => 44]);

        UpdatePluginSettings::call(slug: 'xenforo', settings: [
            'base_url' => 'https://xf.test/',
            'prefix_full' => '',
        ]);

        $this->assertSame(33, config('plugins.xenforo.prefixes.full'));
        $this->assertSame('https://xf.test', config('plugins.xenforo.base_url'));
    }

    public function test_there_is_no_hourly_prefix_check(): void
    {
        $this->artisan('schedule:list')
            ->doesntExpectOutputToContain('xenforo:sync-thread-prefixes')
            ->assertSuccessful();
    }
}
