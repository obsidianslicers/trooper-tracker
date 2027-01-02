<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Admin\Plugins\Commands;

use App\Models\Trooper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Plugins\UsesFixturePlugins;
use Tests\TestCase;

class UpdatePluginSettingsControllerTest extends TestCase
{
    use RefreshDatabase;
    use UsesFixturePlugins;

    public function test_invoke_saves_the_settings(): void
    {
        $plugins = $this->useFixturePlugins();
        $trooper = Trooper::factory()->asSystemOwner()->create();

        $response = $this->actingAs($trooper)->post(route(
            'admin.plugins.settings.update',
            ['slug' => 'hello'],
        ), [
            'settings' => ['greeting' => 'Howdy', 'api_key' => 'abc', 'is_loud' => '1', 'volume' => '5'],
        ]);

        $response->assertRedirect(route('admin.plugins.index'));
        $this->assertSame(
            ['greeting' => 'Howdy', 'api_key' => 'abc', 'is_loud' => true, 'volume' => 5],
            $plugins->settings('hello'),
        );
    }

    public function test_invoke_saving_one_setting_leaves_the_others_following_the_environment(): void
    {
        $plugins = $this->useFixturePlugins();
        $trooper = Trooper::factory()->asSystemOwner()->create();
        $this->fakeEnvironment('Hi from env', 'env-secret', true, '7');

        // The form sends back every field as it was shown, with only the greeting changed
        $this->actingAs($trooper)->post(route('admin.plugins.settings.update', ['slug' => 'hello']), [
            'settings' => ['greeting' => 'Howdy', 'api_key' => '', 'is_loud' => '1', 'volume' => '7'],
        ]);
        $this->fakeEnvironment('Hi from env', 'new-env-secret', false, '8');

        $this->assertSame(['greeting' => 'Howdy'], $plugins->record('hello')->settings);
        $this->assertSame(
            ['greeting' => 'Howdy', 'api_key' => 'new-env-secret', 'is_loud' => false, 'volume' => 8],
            $plugins->settings('hello'),
        );
    }

    public function test_invoke_saves_false_and_zero_over_the_environment(): void
    {
        $plugins = $this->useFixturePlugins();
        $trooper = Trooper::factory()->asSystemOwner()->create();
        $this->fakeEnvironment('Hi from env', 'env-secret', true, '7');

        $this->actingAs($trooper)->post(route('admin.plugins.settings.update', ['slug' => 'hello']), [
            'settings' => ['greeting' => 'Hi from env', 'api_key' => 'typed', 'is_loud' => '0', 'volume' => '0'],
        ]);

        $this->assertSame(
            ['greeting' => 'Hi from env', 'api_key' => 'typed', 'is_loud' => false, 'volume' => 0],
            $plugins->settings('hello'),
        );
        $this->assertSame(
            ['api_key' => 'typed', 'is_loud' => false, 'volume' => 0],
            $plugins->record('hello')->settings,
        );
    }

    public function test_invoke_validates_values_against_the_setting_type(): void
    {
        $plugins = $this->useFixturePlugins();
        $trooper = Trooper::factory()->asSystemOwner()->create();

        $response = $this->actingAs($trooper)->post(route(
            'admin.plugins.settings.update',
            ['slug' => 'hello'],
        ), [
            'settings' => ['is_loud' => 'not-a-boolean'],
        ]);

        $response->assertSessionHasErrors('settings.is_loud');
        $this->assertNull($plugins->record('hello'));
    }

    /**
     * Values the hello plugin's config/config.php would read from .env.
     */
    private function fakeEnvironment(string $greeting, string $api_key, bool $is_loud, string $volume): void
    {
        config(['plugins.hello' => [
            'greeting' => $greeting,
            'api_key' => $api_key,
            'is_loud' => $is_loud,
            'levels' => ['volume' => $volume],
        ]]);
    }
}
