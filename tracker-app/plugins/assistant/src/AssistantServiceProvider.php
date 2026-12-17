<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Assistant;

use Anthropic\Client;
use App\Models\Trooper;
use App\Plugins\PluginServiceProvider;
use App\Services\TranslationService;
use Illuminate\Support\Facades\Auth;
use RuntimeException;
use TroopTracker\Plugins\Assistant\Contracts\ClaudeClient;
use TroopTracker\Plugins\Assistant\Support\AnthropicClaudeClient;
use TroopTracker\Plugins\Assistant\Support\AssistantSettings;

class AssistantServiceProvider extends PluginServiceProvider
{
    protected function registerPlugin(): void
    {
        $this->app->singleton(AssistantSettings::class);

        $this->app->bind(ClaudeClient::class, function (): ClaudeClient
        {
            $key = $this->app->make(AssistantSettings::class)->apiKey();

            if (!class_exists(Client::class) || $key === null)
            {
                throw new RuntimeException('Ask needs anthropic-ai/sdk and an API key.');
            }

            return new AnthropicClaudeClient($key, (float) config('plugins.assistant.timeout'));
        });
    }

    public function bootPlugin(): void
    {
        $this->addToSlot(
            'navbar.member-links',
            'assistant::navbar-button',
            when: fn (): bool => $this->forMembers() && $this->settings()->showsInNavbar(),
        );
        $this->addToSlot(
            'page.top:faq',
            'assistant::faq-prompt',
            when: fn (): bool => $this->forMembers() && $this->settings()->showsOnFaq(),
        );

        // The drawer opens from the navbar on any page, so it loads everywhere unless the
        // navbar button is off; then only the FAQ page needs it.
        $this->addToSlot(
            'page.scripts',
            'assistant::drawer',
            data: fn (): array => ['drawer' => $this->drawerProps()],
            when: fn (): bool => $this->forMembers() && $this->drawerIsNeeded(),
        );

        $this->addToSlot('admin.dashboard.cards', 'assistant::admin.dashboard-card', when: fn (): bool => (bool) Auth::user()?->is_administrator);

        $this->addSystemCheck(
            'assistant::plugin.Ask: the anthropic-ai/sdk package is installed',
            fn (): bool => class_exists(Client::class),
        );
        $this->addSystemCheck(
            'assistant::plugin.Ask: a Claude API key is set',
            fn (): bool => $this->app->make(AssistantSettings::class)->apiKey() !== null,
        );
    }

    /**
     * Ask is for signed-in, active troopers only, the same ones its routes accept.
     */
    private function forMembers(): bool
    {
        $trooper = Auth::user();

        return $trooper instanceof Trooper && $trooper->is_active;
    }

    private function drawerIsNeeded(): bool
    {
        $settings = $this->settings();

        return $settings->showsInNavbar()
            || ($settings->showsOnFaq() && request()->routeIs('faq'));
    }

    private function settings(): AssistantSettings
    {
        return $this->app->make(AssistantSettings::class);
    }

    /**
     * @return array<string, mixed>
     */
    private function drawerProps(): array
    {
        return [
            'ask_url' => route('plugins.assistant.ask'),
            'feedback_url' => route('plugins.assistant.feedback'),
            'help_url' => route('faq'),
            'max_question_chars' => (int) config('plugins.assistant.max_question_chars'),
            'reads_records' => $this->settings()->readsRecordsOf(Auth::user()),
            'messages' => $this->app->make(TranslationService::class)->groups('assistant::assistant'),
        ];
    }
}
