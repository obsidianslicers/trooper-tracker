<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Xenforo\Tests;

use App\Messages\Plugins\Commands\UpdatePluginSettings;
use App\Messages\Plugins\PageData\UpdatePluginSettingsPageData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SettingsEnvironmentTest extends TestCase
{
    use RefreshDatabase;
    use UsesXenforoPlugin;

    public function test_saving_the_form_as_shown_keeps_the_env_switches(): void
    {
        Queue::fake();
        $plugins = $this->enableXenforo();
        $saved = $plugins->savedSettings('xenforo');
        // .env set after the plugin was enabled, so none of it is saved
        $plugins->rememberConfig('xenforo', array_replace_recursive(config('plugins.xenforo'), [
            'name' => 'Env Forum',
            'require_xenforo' => true,
            'prefixes' => ['open' => '21'],
        ]));
        $form = collect(UpdatePluginSettingsPageData::call(slug: 'xenforo')['settings'])
            ->mapWithKeys(fn ($field): array => [$field->resource->key => $field->toArray(request())['value']])
            ->all();

        UpdatePluginSettings::call(slug: 'xenforo', settings: ['api_user' => '9'] + $form);

        $this->assertSame('Env Forum', $form['name']);
        $this->assertSame('1', $form['require_xenforo']);
        $this->assertSame('21', $form['prefix_open']);
        $this->assertEquals($saved + ['api_user' => '9'], $plugins->savedSettings('xenforo'));
        $this->assertTrue($plugins->setting('xenforo', 'require_xenforo'));
        $this->assertSame('21', $plugins->setting('xenforo', 'prefix_open'));
    }
}
