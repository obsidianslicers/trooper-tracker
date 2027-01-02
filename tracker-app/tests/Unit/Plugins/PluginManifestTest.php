<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins;

use App\Enums\PluginCapability;
use App\Plugins\PluginManifest;
use App\Plugins\PluginSetting;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PluginManifestTest extends TestCase
{
    public function test_from_array_reads_every_field(): void
    {
        $subject = PluginManifest::fromArray([
            'slug' => 'my-plugin',
            'name' => 'My Plugin',
            'version' => '1.2.3',
            'description' => 'Does things.',
            'author' => 'Someone',
            'namespace' => '\\Acme\\MyPlugin\\',
            'provider' => '\\Acme\\MyPlugin\\MyServiceProvider',
            'settings' => [
                ['key' => 'api_key', 'type' => 'secret'],
                ['key' => 'greeting', 'group' => 'Manners', 'config' => 'texts.greeting'],
            ],
        ], '/plugins/my-plugin/');

        $this->assertSame('my-plugin', $subject->slug);
        $this->assertSame('My Plugin', $subject->name);
        $this->assertSame('Acme\\MyPlugin\\', $subject->namespace);
        $this->assertSame('Acme\\MyPlugin\\MyServiceProvider', $subject->provider);
        $this->assertSame('/plugins/my-plugin', $subject->path);
        $this->assertSame('/plugins/my-plugin/src', $subject->source_path);
        $this->assertSame('/plugins/my-plugin/database/migrations', $subject->migrationsPath());
        $this->assertTrue($subject->hasSettings());
        $this->assertSame('secret', $subject->settings[0]->type);
        $this->assertSame('', $subject->settings[0]->group);
        $this->assertSame('Manners', $subject->settings[1]->group);
        $this->assertSame('api_key', $subject->settings[0]->configKey());
        $this->assertSame('texts.greeting', $subject->settings[1]->configKey());
    }

    public function test_from_array_reads_requirements(): void
    {
        $manifest = PluginManifest::fromArray([
            'slug' => 'ok',
            'provider' => 'A\\B',
            'namespace' => 'A',
            'requires' => [
                'php' => '^8.2',
                'trooptracker' => '^1.0',
                'plugins' => ['xenforo' => '^1.0'],
            ],
        ], '/tmp/ok');

        $this->assertSame(['php' => '^8.2', 'trooptracker' => '^1.0'], $manifest->requires);
        $this->assertSame(['xenforo' => '^1.0'], $manifest->plugin_requires);
    }

    public function test_from_array_reads_capabilities(): void
    {
        $manifest = PluginManifest::fromArray([
            'slug' => 'ok',
            'provider' => 'A\\B',
            'namespace' => 'A',
            'capabilities' => ['login', 'events'],
        ], '/tmp/ok');

        $this->assertSame(
            [PluginCapability::LOGIN, PluginCapability::EVENTS],
            $manifest->capabilities,
        );
        $this->assertTrue($manifest->can(PluginCapability::LOGIN));
        $this->assertFalse($manifest->can(PluginCapability::MIDDLEWARE));
    }

    public function test_requirements_default_to_none(): void
    {
        $manifest = PluginManifest::fromArray(
            ['slug' => 'ok', 'provider' => 'A\\B', 'namespace' => 'A'],
            '/tmp/ok',
        );

        $this->assertSame([], $manifest->requires);
        $this->assertSame([], $manifest->plugin_requires);
    }

    #[DataProvider('invalidManifests')]
    public function test_from_array_rejects_invalid_manifests(array $data): void
    {
        $this->expectException(InvalidArgumentException::class);

        PluginManifest::fromArray($data, '/plugins/x');
    }

    public static function invalidManifests(): array
    {
        return [
            'missing slug' => [['provider' => 'A\\B', 'namespace' => 'A']],
            'bad slug' => [['slug' => 'Bad Slug', 'provider' => 'A\\B', 'namespace' => 'A']],
            'missing provider' => [['slug' => 'ok', 'namespace' => 'A']],
            'local without namespace' => [['slug' => 'ok', 'provider' => 'A\\B']],
            'bad setting type' => [[
                'slug' => 'ok',
                'provider' => 'A\\B',
                'namespace' => 'A',
                'settings' => [['key' => 'x', 'type' => 'color']],
            ]],
            'unknown capability' => [[
                'slug' => 'ok',
                'provider' => 'A\\B',
                'namespace' => 'A',
                'capabilities' => ['root-access'],
            ]],
            'requires not an object' => [[
                'slug' => 'ok',
                'provider' => 'A\\B',
                'namespace' => 'A',
                'requires' => 'php 8',
            ]],
            'requires with a non-string version' => [[
                'slug' => 'ok',
                'provider' => 'A\\B',
                'namespace' => 'A',
                'requires' => ['plugins' => ['other' => 1]],
            ]],
            'bad setting key' => [[
                'slug' => 'ok',
                'provider' => 'A\\B',
                'namespace' => 'A',
                'settings' => [['key' => 'Bad-Key']],
            ]],
            'bad setting config key' => [[
                'slug' => 'ok',
                'provider' => 'A\\B',
                'namespace' => 'A',
                'settings' => [['key' => 'ok', 'config' => 'plugins..x']],
            ]],
        ];
    }

    public function test_setting_cast_and_rules_follow_the_type(): void
    {
        $number = PluginSetting::fromArray(['key' => 'limit', 'type' => 'number']);
        $boolean = PluginSetting::fromArray(['key' => 'flag', 'type' => 'boolean']);
        $url = PluginSetting::fromArray(['key' => 'hook', 'type' => 'url']);

        $this->assertSame(5, $number->cast('5'));
        $this->assertNull($number->cast(''));
        $this->assertTrue($boolean->cast('1'));
        $this->assertFalse($boolean->cast(null));
        $this->assertSame('https://x.test', $url->cast(' https://x.test '));
        $this->assertContains('url', $url->rules());
    }

    public function test_setting_compares_values_once_cast_to_its_type(): void
    {
        $number = PluginSetting::fromArray(['key' => 'limit', 'type' => 'number']);
        $boolean = PluginSetting::fromArray(['key' => 'flag', 'type' => 'boolean']);
        $text = PluginSetting::fromArray(['key' => 'name']);

        $this->assertTrue($number->isSameValue('7.0', 7));
        $this->assertFalse($number->isSameValue('0', null));
        $this->assertTrue($boolean->isSameValue('1', true));
        $this->assertFalse($boolean->isSameValue('0', true));
        $this->assertTrue($text->isSameValue(' Hi ', 'Hi'));
        $this->assertFalse($text->isSameValue('', 'Hi'));
    }
}
