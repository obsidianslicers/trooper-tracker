<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Assistant\Tests;

use App\Models\Trooper;
use App\Plugins\PluginManager;
use App\Plugins\PluginManifest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use ReflectionMethod;
use Tests\TestCase;
use TroopTracker\Plugins\Assistant\Messages\Commands\AskAssistant;
use TroopTracker\Plugins\Assistant\Support\AssistantPrompt;
use TroopTracker\Plugins\Assistant\Support\PageCatalogue;

class PageCatalogueTest extends TestCase
{
    use RefreshDatabase;
    use UsesAssistantPlugin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enableAssistant();
    }

    public function test_every_page_has_notes_and_every_note_is_for_a_page(): void
    {
        $entries = $this->invoke('entries');
        $notes = $this->invoke('parse', $this->invoke('read', dirname(__DIR__).'/guide/pages.md'));

        $this->assertEqualsCanonicalizing(array_keys($entries), array_keys($notes));

        foreach ($notes as $key => $page)
        {
            $this->assertNotEmpty($page['notes']['member'] ?? null, "{$key} has notes for everyone");
            $this->assertEmpty(
                array_diff(array_keys($page['notes']), ['member', 'event_creator', 'moderator', 'administrator']),
                "{$key} only has notes for known roles",
            );
        }
    }

    public function test_notes_for_staff_reach_only_staff(): void
    {
        $member = Trooper::factory()->asMember()->withVerifiedEmail()->create();
        $coordinator = Trooper::factory()->asEventCoordinator()->withVerifiedEmail()->create();

        $member_pages = PageCatalogue::for($member);
        $coordinator_pages = PageCatalogue::for($coordinator);

        $this->assertStringContainsString('Sign Up', $member_pages['events']['notes']);
        $this->assertStringNotContainsString('Broadcast an Instant Message', $member_pages['events']['notes']);
        $this->assertStringContainsString('Broadcast an Instant Message', $coordinator_pages['events']['notes']);
        $this->assertArrayNotHasKey('admin_create_event', $member_pages);
        $this->assertStringContainsString('Parse Message', $coordinator_pages['admin_create_event']['notes']);
        $this->assertArrayNotHasKey('admin_dashboard', $coordinator_pages);
    }

    public function test_the_notes_go_into_the_cached_instructions(): void
    {
        $coordinator = Trooper::factory()->asEventCoordinator()->withVerifiedEmail()->create();
        $this->claude->queue(FakeClaudeClient::answer('Paste it in.', ['admin_create_event']));

        AskAssistant::call(actor: $coordinator, question: 'How do I paste a forum event request?');

        $context = $this->claude->requests[0]['system'][1];
        $this->assertSame(['type' => 'ephemeral'], $context['cache_control']);
        $this->assertStringContainsString("## admin_create_event: Create an event\n", $context['text']);
        $this->assertStringContainsString('paste the request for appearance', $context['text']);
    }

    public function test_an_enabled_plugin_adds_its_own_pages_and_notes(): void
    {
        $this->withNotesPlugin();
        $member = Trooper::factory()->asMember()->withVerifiedEmail()->create();
        $moderator = Trooper::factory()->asModerator()->withVerifiedEmail()->create();

        $member_pages = PageCatalogue::for($member);
        $moderator_pages = PageCatalogue::for($moderator);

        $this->assertSame('Old troops', $member_pages['old_troops']['label']);
        $this->assertSame(route('events.closed', ['ran_by' => 'garrison']), $member_pages['old_troops']['url']);
        $this->assertStringContainsString('Test Garrison gives credit for old troops.', $member_pages['old_troops']['notes']);
        $this->assertStringContainsString('The token is :token.', $member_pages['old_troops']['notes']);
        $this->assertStringNotContainsString('Troop Verifications', $member_pages['old_troops']['notes']);
        $this->assertStringContainsString('Troop Verifications', $moderator_pages['old_troops']['notes']);
        $this->assertArrayNotHasKey('staff_only', $member_pages);
        $this->assertArrayHasKey('staff_only', $moderator_pages);
    }

    public function test_a_path_is_the_page_or_the_page_it_is_reached_from(): void
    {
        $member = Trooper::factory()->asMember()->withVerifiedEmail()->create();
        $coordinator = Trooper::factory()->asEventCoordinator()->withVerifiedEmail()->create();
        $path = fn (string $route, array $parameters = []): string => (string) parse_url(route($route, $parameters), PHP_URL_PATH);
        $member_pages = PageCatalogue::for($member);

        $this->assertSame(['key' => 'events_calendar', 'is_exact' => true], PageCatalogue::forPath($member_pages, $path('events.calendar')));
        $this->assertSame(['key' => 'events', 'is_exact' => false], PageCatalogue::forPath($member_pages, $path('events.display', ['event' => 12])));
        $this->assertSame(
            ['key' => 'admin_events', 'is_exact' => false],
            PageCatalogue::forPath(PageCatalogue::for($coordinator), $path('admin.events.edit', ['event' => 12])),
        );
        $this->assertNull(PageCatalogue::forPath($member_pages, $path('admin.events.edit', ['event' => 12])));
        $this->assertNull(PageCatalogue::forPath($member_pages, '/no/such/page'));
    }

    public function test_the_instructions_name_the_optional_features_that_are_off(): void
    {
        $this->withNotesPlugin(enabled: false);

        $prompt = new AssistantPrompt([], 'claude-sonnet-5-5');
        $context = $prompt->request($prompt->messages([], 'Hi'))['system'][1]['text'];

        $this->assertStringContainsString('Optional features turned off on this site: Notes Plugin.', $context);
        $this->assertStringContainsString('never suggest them', $context);
    }

    private function withNotesPlugin(bool $enabled = true): void
    {
        $manifest = PluginManifest::fromArray([
            'slug' => 'notes-plugin',
            'name' => 'Notes Plugin',
            'namespace' => 'NotesPlugin',
            'provider' => 'NotesPlugin\\Provider',
            'settings' => [
                ['key' => 'garrison', 'type' => 'text', 'default' => 'Test Garrison'],
                ['key' => 'token', 'type' => 'secret', 'default' => 'not-for-claude'],
            ],
        ], __DIR__.'/fixtures/notes-plugin');
        $all = ['notes-plugin' => $manifest];

        $plugins = Mockery::mock($this->app->make(PluginManager::class));
        $plugins->shouldReceive('all')->andReturn($all);
        $plugins->shouldReceive('enabled')->andReturn($enabled ? $all : []);
        $plugins->shouldReceive('settings')->with('notes-plugin')
            ->andReturn(['garrison' => 'Test Garrison', 'token' => 'not-for-claude']);
        $this->app->instance(PluginManager::class, $plugins);
    }

    private function invoke(string $method, mixed ...$arguments): mixed
    {
        return (new ReflectionMethod(PageCatalogue::class, $method))->invoke(null, ...$arguments);
    }
}
