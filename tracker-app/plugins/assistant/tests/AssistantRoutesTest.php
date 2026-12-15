<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Assistant\Tests;

use App\Models\Trooper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;
use TroopTracker\Plugins\Assistant\Models\AssistantFeedback;
use TroopTracker\Plugins\Assistant\Models\AssistantUsage;

class AssistantRoutesTest extends TestCase
{
    use RefreshDatabase;
    use UsesAssistantPlugin;

    private Trooper $trooper;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enableAssistant();
        $this->trooper = Trooper::factory()->asMember()->withVerifiedEmail()->create();
        RateLimiter::clear('assistant:minute:'.$this->trooper->id);
    }

    public function test_streams_lookups_the_answer_then_the_final_reply(): void
    {
        $this->claude->queue(
            FakeClaudeClient::toolCall('search_faq', ['query' => 'costume']),
            FakeClaudeClient::answer('Open My account, Costumes tab.', ['account']),
        );

        $response = $this->actingAs($this->trooper)
            ->postJson(route('plugins.assistant.ask'), ['question' => 'How do I change my costume?'])
            ->assertOk()
            ->assertHeader('Content-Type', 'text/event-stream; charset=utf-8');
        $events = $this->events($response->streamedContent());

        $this->assertSame(['event' => 'status', 'data' => ['text' => 'Searching the Help page...']], $events[0]);

        $deltas = array_filter($events, fn (array $event): bool => $event['event'] === 'delta');
        $this->assertGreaterThan(1, count($deltas));
        $this->assertSame('Open My account, Costumes tab.', implode('', array_column(array_column($deltas, 'data'), 'text')));

        $this->assertSame(['event' => 'update', 'data' => '</stream>'], array_pop($events));
        $this->assertSame(['event' => 'done', 'data' => [
            'status' => 'answered',
            'answer' => 'Open My account, Costumes tab.',
            'pages' => [['key' => 'account', 'label' => 'My account', 'url' => route('account.index')]],
        ]], array_pop($events));
    }

    public function test_pads_only_the_status_lines_when_the_host_buffers(): void
    {
        config(['plugins.assistant.stream_padding' => 1024]);
        $this->claude->queue(
            FakeClaudeClient::toolCall('search_faq', ['query' => 'costume']),
            FakeClaudeClient::answer('Open My account, Costumes tab.', ['account']),
        );

        $content = $this->actingAs($this->trooper)
            ->postJson(route('plugins.assistant.ask'), ['question' => 'How do I change my costume?'])
            ->assertOk()
            ->streamedContent();
        $frames = array_values(array_filter(explode("\n\n", $content)));
        $padding = ':'.str_repeat(' ', 1024);

        $this->assertStringStartsWith('event: status', $frames[0]);
        $this->assertSame($padding, $frames[1]);
        $this->assertSame(1, substr_count($content, $padding));
        $this->assertSame('done', $this->events($content)[count($this->events($content)) - 2]['event']);
    }

    public function test_says_when_ask_is_resting_for_the_month(): void
    {
        $this->enableAssistant(['monthly_cap' => 1]);
        AssistantUsage::create([
            AssistantUsage::TROOPER_ID => $this->trooper->id,
            AssistantUsage::USAGE_DATE => now()->startOfDay(),
            AssistantUsage::COST => 2.0,
        ]);

        $content = $this->actingAs($this->trooper)
            ->postJson(route('plugins.assistant.ask'), ['question' => 'Hi?'])
            ->assertOk()
            ->streamedContent();
        $done = $this->events($content)[0];

        $this->assertSame('done', $done['event']);
        $this->assertSame('paused_for_month', $done['data']['status']);
        $this->assertStringContainsString('1st of next month', $done['data']['message']);
        $this->assertSame([], $this->claude->requests);
    }

    public function test_rejects_long_questions(): void
    {
        $this->actingAs($this->trooper)
            ->postJson(route('plugins.assistant.ask'), ['question' => str_repeat('a', 501)])
            ->assertUnprocessable();

        $this->assertSame([], $this->claude->requests);
    }

    public function test_the_page_must_be_a_path_on_this_site(): void
    {
        $this->actingAs($this->trooper)
            ->postJson(route('plugins.assistant.ask'), ['question' => 'Where am I?', 'page' => 'https://example.com/'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('page');
    }

    public function test_guests_and_pending_troopers_cannot_ask(): void
    {
        $this->postJson(route('plugins.assistant.ask'), ['question' => 'Hi?'])->assertUnauthorized();

        $pending = Trooper::factory()->asPending()->withVerifiedEmail()->create();
        $response = $this->actingAs($pending)
            ->postJson(route('plugins.assistant.ask'), ['question' => 'Hi?']);

        $this->assertGreaterThanOrEqual(300, $response->status());

        $this->assertSame([], $this->claude->requests);
    }

    public function test_keeps_feedback_without_the_trooper(): void
    {
        $this->actingAs($this->trooper)
            ->postJson(route('plugins.assistant.feedback'), [
                'is_helpful' => false,
                'question' => 'How do I change my costume?',
                'answer' => 'Open My account.',
            ])
            ->assertNoContent();

        $feedback = AssistantFeedback::sole();
        $this->assertFalse($feedback->is_helpful);
        $this->assertSame('claude-sonnet-5-5', $feedback->model);
        $this->assertArrayNotHasKey('trooper_id', $feedback->getAttributes());
    }

    public function test_the_navbar_offers_ask_to_active_members(): void
    {
        $this->actingAs($this->trooper)
            ->get(route('events.list'))
            ->assertOk()
            ->assertSee('data-assistant-open', false)
            ->assertSee('assistant-drawer-root', false)
            ->assertDontSee('assistant-faq-prompt', false);
    }

    public function test_the_faq_page_offers_ask_to_active_members(): void
    {
        $this->actingAs($this->trooper)
            ->get(route('faq'))
            ->assertOk()
            ->assertSee('assistant-faq-prompt', false)
            ->assertSee('Ask a question')
            ->assertSee('assistant-drawer-root', false);
    }

    public function test_guests_see_no_ask_on_the_faq_page(): void
    {
        $this->get(route('faq'))
            ->assertOk()
            ->assertDontSee('assistant-faq-prompt', false)
            ->assertDontSee('assistant-drawer-root', false);
    }

    public function test_the_faq_box_can_be_turned_off(): void
    {
        $this->enableAssistant(['show_in_navbar' => true, 'show_on_faq' => false]);

        $this->actingAs($this->trooper)
            ->get(route('faq'))
            ->assertOk()
            ->assertDontSee('assistant-faq-prompt', false)
            ->assertSee('data-assistant-open', false);
    }

    public function test_with_the_navbar_button_off_ask_shows_only_on_the_faq_page(): void
    {
        $this->enableAssistant(['show_in_navbar' => false, 'show_on_faq' => true]);

        $this->actingAs($this->trooper)
            ->get(route('events.list'))
            ->assertOk()
            ->assertDontSee('data-assistant-open', false)
            ->assertDontSee('assistant-drawer-root', false);

        $this->actingAs($this->trooper)
            ->get(route('faq'))
            ->assertOk()
            ->assertSee('assistant-faq-prompt', false)
            ->assertSee('assistant-drawer-root', false);
    }

    public function test_with_every_place_off_ask_loads_nowhere(): void
    {
        $this->enableAssistant(['show_in_navbar' => false, 'show_on_faq' => false]);

        $this->actingAs($this->trooper)
            ->get(route('faq'))
            ->assertOk()
            ->assertDontSee('data-assistant-open', false)
            ->assertDontSee('assistant-drawer-root', false);
    }

    public function test_the_usage_page_is_for_administrators(): void
    {
        $this->actingAs($this->trooper)->get(route('plugins.assistant.admin.index'))->assertForbidden();

        $admin = Trooper::factory()->asSystemOwner()->withVerifiedEmail()->create();
        $this->actingAs($admin)
            ->get(route('plugins.assistant.admin.index'))
            ->assertOk()
            ->assertSee('Member feedback');
    }

    /**
     * Splits a server-sent event stream into its events, decoding JSON data.
     *
     * @return list<array{event: string, data: mixed}>
     */
    private function events(string $content): array
    {
        $events = [];

        foreach (array_filter(explode("\n\n", $content)) as $frame)
        {
            if (str_starts_with($frame, ':'))
            {
                continue;
            }

            preg_match('/^event: (.*)\ndata: (.*)$/s', $frame, $match);
            $events[] = ['event' => $match[1], 'data' => json_decode($match[2], true) ?? $match[2]];
        }

        return $events;
    }
}
