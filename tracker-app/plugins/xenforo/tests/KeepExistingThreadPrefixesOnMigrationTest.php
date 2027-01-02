<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Tests;

use App\Models\Plugin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KeepExistingThreadPrefixesOnMigrationTest extends TestCase
{
    use RefreshDatabase;
    use UsesXenforoPlugin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enableXenforo();
    }

    public function test_a_tracker_with_saved_prefix_ids_keeps_prefixes_on(): void
    {
        $this->saveSettings(['prefix_open' => '7']);

        $this->migrate();

        $this->assertTrue($this->settings()['use_prefixes']);
    }

    public function test_a_tracker_without_prefix_ids_stays_off(): void
    {
        $this->saveSettings(['prefix_open' => '']);

        $this->migrate();

        $this->assertArrayNotHasKey('use_prefixes', $this->settings());
    }

    public function test_a_choice_already_saved_is_kept(): void
    {
        $this->saveSettings(['prefix_open' => '7', 'use_prefixes' => false]);

        $this->migrate();

        $this->assertFalse($this->settings()['use_prefixes']);
    }

    public function test_the_env_variable_is_saved_so_the_settings_page_shows_it(): void
    {
        $this->saveSettings([]);
        putenv('XENFORO_USE_PREFIXES=true');

        try
        {
            $this->migrate();
        }
        finally
        {
            putenv('XENFORO_USE_PREFIXES');
        }

        $this->assertTrue($this->settings()['use_prefixes']);
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function saveSettings(array $settings): void
    {
        $record = Plugin::query()->where(Plugin::SLUG, 'xenforo')->firstOrFail();
        $record->settings = $settings;
        $record->save();
    }

    /**
     * @return array<string, mixed>
     */
    private function settings(): array
    {
        return Plugin::query()->where(Plugin::SLUG, 'xenforo')->firstOrFail()->settings;
    }

    private function migrate(): void
    {
        $migration = require dirname(__DIR__)
            .'/database/migrations/2027_01_02_000001_keep_existing_xenforo_thread_prefixes_on.php';
        $migration->up();
    }
}
