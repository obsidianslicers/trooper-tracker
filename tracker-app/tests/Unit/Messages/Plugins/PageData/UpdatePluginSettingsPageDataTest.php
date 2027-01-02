<?php

declare(strict_types=1);

namespace Tests\Unit\Messages\Plugins\PageData;

use App\Messages\Plugins\PageData\UpdatePluginSettingsPageData;
use App\Plugins\PluginManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\Feature\Plugins\UsesFixturePlugins;
use Tests\TestCase;

class UpdatePluginSettingsPageDataTest extends TestCase
{
    use RefreshDatabase;
    use UsesFixturePlugins;

    public function test_handle_fills_the_form_but_never_sends_a_saved_secret(): void
    {
        $plugins = $this->useFixturePlugins();
        $plugins->updateSettings('hello', ['greeting' => 'Howdy', 'api_key' => 'super-secret', 'is_loud' => true]);

        $result = $this->payload($plugins);
        $fields = collect($result['settings'])->keyBy('key');

        $this->assertSame(['slug' => 'hello', 'name' => 'Hello'], $result['plugin']);
        $this->assertSame('Howdy', $fields['greeting']['value']);
        $this->assertSame('', $fields['api_key']['value']);
        $this->assertTrue($fields['api_key']['is_saved']);
        $this->assertSame('1', $fields['is_loud']['value']);
        $this->assertStringNotContainsString('super-secret', json_encode($result));
    }

    public function test_handle_uses_the_defaults_before_anything_is_saved(): void
    {
        $plugins = $this->useFixturePlugins();

        $fields = collect($this->payload($plugins)['settings'])->keyBy('key');

        $this->assertSame('Hello', $fields['greeting']['value']);
        $this->assertFalse($fields['api_key']['is_saved']);
        $this->assertSame('0', $fields['is_loud']['value']);
        $this->assertSame('3', $fields['volume']['value']);
        $this->assertFalse($fields['greeting']['is_from_environment']);
    }

    public function test_handle_shows_environment_values_but_never_an_environment_secret(): void
    {
        $plugins = $this->useFixturePlugins();
        config(['plugins.hello' => [
            'greeting' => 'Hi from env',
            'api_key' => 'env-secret',
            'is_loud' => true,
            'levels' => ['volume' => '7'],
        ]]);

        $result = $this->payload($plugins);
        $fields = collect($result['settings'])->keyBy('key');

        $this->assertSame('Hi from env', $fields['greeting']['value']);
        $this->assertSame('1', $fields['is_loud']['value']);
        $this->assertSame('7', $fields['volume']['value']);
        $this->assertSame('', $fields['api_key']['value']);
        $this->assertFalse($fields['api_key']['is_saved']);
        $this->assertTrue($fields['api_key']['is_from_environment']);
        $this->assertTrue($fields['volume']['is_from_environment']);
        $this->assertStringNotContainsString('env-secret', json_encode($result));
    }

    public function test_handle_prefers_saved_values_even_false_and_zero(): void
    {
        $plugins = $this->useFixturePlugins();
        config(['plugins.hello' => ['is_loud' => true, 'levels' => ['volume' => '7']]]);
        $plugins->updateSettings('hello', ['is_loud' => false, 'volume' => 0]);

        $fields = collect($this->payload($plugins)['settings'])->keyBy('key');

        $this->assertSame('0', $fields['is_loud']['value']);
        $this->assertSame('0', $fields['volume']['value']);
        $this->assertFalse($fields['volume']['is_from_environment']);
    }

    public function test_handle_sends_each_setting_s_group(): void
    {
        $fields = collect($this->payload($this->useFixturePlugins())['settings'])->keyBy('key');

        $this->assertSame('Manners', $fields['greeting']['group']);
        $this->assertSame('Manners', $fields['is_loud']['group']);
        $this->assertNull($fields['api_key']['group']);
    }

    public function test_handle_is_not_found_for_an_unknown_plugin(): void
    {
        $this->expectException(NotFoundHttpException::class);

        (new UpdatePluginSettingsPageData('nope'))->handle($this->useFixturePlugins());
    }

    /**
     * What the settings page receives, with the Resources serialized.
     *
     * @return array<string, mixed>
     */
    private function payload(PluginManager $plugins): array
    {
        return json_decode(json_encode((new UpdatePluginSettingsPageData('hello'))->handle($plugins)), true);
    }
}
