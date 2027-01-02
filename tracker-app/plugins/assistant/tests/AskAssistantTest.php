<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Assistant\Tests;

use App\Models\Faq;
use App\Models\FaqSection;
use App\Models\Organization;
use App\Models\Trooper;
use App\Models\TrooperAssignment;
use App\Plugins\PluginManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;
use Tests\TestCase;
use TroopTracker\Plugins\Assistant\Enums\AskOutcome;
use TroopTracker\Plugins\Assistant\Messages\Commands\AskAssistant;
use TroopTracker\Plugins\Assistant\Models\AssistantUsage;

class AskAssistantTest extends TestCase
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

    public function test_answers_with_a_link_after_searching_the_faq(): void
    {
        $section = FaqSection::factory()->create([FaqSection::LABEL => 'Costumes']);
        Faq::factory()->withSection($section)->create([
            Faq::TITLE => 'How do I add a costume?',
            Faq::DESCRIPTION => 'Open **My account**, then the Costumes tab.',
        ]);
        $this->claude->queue(
            FakeClaudeClient::toolCall('search_faq', ['query' => 'add costume']),
            FakeClaudeClient::answer('Open My account, Costumes tab.', ['account']),
        );

        $reply = AskAssistant::call(actor: $this->trooper, question: 'How do I change my costume?');

        $this->assertSame(AskOutcome::ANSWERED, $reply->outcome);
        $this->assertSame('Open My account, Costumes tab.', $reply->answer);
        $this->assertSame([['key' => 'account', 'label' => 'My account', 'url' => route('account.index')]], $reply->pages);

        $tool_result = $this->claude->requests[1]['messages'][2]['content'][0];
        $this->assertSame('tool_result', $tool_result['type']);
        $this->assertSame('toolu_1', $tool_result['tool_use_id']);
        $this->assertStringContainsString('Open My account, then the Costumes tab.', $tool_result['content']);
    }

    public function test_streams_only_the_answer_text_of_the_final_reply(): void
    {
        $this->claude->queue(
            FakeClaudeClient::toolCall('search_faq', ['query' => 'costume']),
            FakeClaudeClient::answer("Open \"My account\",\nthen Costumes.", ['account']),
        );
        $streamed = '';

        $reply = AskAssistant::call(
            actor: $this->trooper,
            question: 'How do I add a costume?',
            on_answer_text: function (string $text) use (&$streamed): void
            {
                $streamed .= $text;
            },
        );

        $this->assertSame("Open \"My account\",\nthen Costumes.", $streamed);
        $this->assertSame($reply->answer, $streamed);
    }

    public function test_a_repeated_lookup_is_not_run_again(): void
    {
        $this->claude->queue(
            FakeClaudeClient::toolCall('get_tracker_rules', ['topic' => 'troop_counting'], 'toolu_1'),
            FakeClaudeClient::toolCall('get_tracker_rules', ['topic' => 'troop_counting'], 'toolu_2'),
            FakeClaudeClient::answer('Attended troops count.'),
        );
        $lookups = [];

        AskAssistant::call(
            actor: $this->trooper,
            question: 'How are troops counted?',
            on_lookup: function (string $tool, array $input) use (&$lookups): void
            {
                $lookups[] = [$tool, $input];
            },
        );

        $this->assertSame([['get_tracker_rules', ['topic' => 'troop_counting']]], $lookups);
        $first = $this->claude->requests[1]['messages'][2]['content'][0];
        $repeat = $this->claude->requests[2]['messages'][4]['content'][0];
        $this->assertStringContainsString('ATTENDED', strtoupper($first['content']));
        $this->assertSame('toolu_2', $repeat['tool_use_id']);
        $this->assertStringContainsString('already looked this up', $repeat['content']);
    }

    public function test_sends_only_the_question_and_recent_exchanges(): void
    {
        $this->claude->queue(FakeClaudeClient::answer('Sure.'));
        $history = array_map(fn (int $i): array => ['question' => "Q{$i}", 'answer' => "A{$i}"], range(1, 5));

        AskAssistant::call(actor: $this->trooper, question: 'Q6', history: $history);

        $messages = $this->claude->requests[0]['messages'];
        $this->assertSame(['Q3', 'A3', 'Q4', 'A4', 'Q5', 'A5', 'Q6'], array_column($messages, 'content'));
        $this->assertStringNotContainsString($this->trooper->email, json_encode($this->claude->requests[0]));
        $this->assertStringNotContainsString($this->trooper->display_name, json_encode($this->claude->requests[0]));
    }

    public function test_says_who_is_asking_and_from_which_page_after_the_cached_part(): void
    {
        $legion = Organization::factory()->withName('501st Legion')->create();
        $garrison = Organization::factory()->withName('Midwest Garrison')->withParent($legion)->asRegion()->create();
        TrooperAssignment::factory()->forTrooper($this->trooper)->forOrganization($garrison)->asMember()->create();
        $this->claude->queue(FakeClaudeClient::answer('Press Sign Up.'));

        AskAssistant::call(
            actor: $this->trooper,
            question: 'How do I sign up here?',
            page: (string) parse_url(route('events.display', ['event' => 7]), PHP_URL_PATH),
        );

        $system = $this->claude->requests[0]['system'];
        $this->assertCount(3, $system);
        $this->assertArrayHasKey('cache_control', $system[1]);
        $this->assertArrayNotHasKey('cache_control', $system[2]);
        $this->assertStringContainsString('- Role: member', $system[2]['text']);
        $this->assertStringContainsString('- Member of: 501st Legion › Midwest Garrison', $system[2]['text']);
        $this->assertStringContainsString('- Asked from: a page within "Upcoming events" (page key events)', $system[2]['text']);
        $this->assertStringNotContainsString('Moderator for', $system[2]['text']);
        $this->assertStringNotContainsString($this->trooper->display_name, json_encode($this->claude->requests[0]));
    }

    public function test_offers_only_pages_the_trooper_may_open(): void
    {
        $this->claude->queue(FakeClaudeClient::answer('See command staff.', ['admin_dashboard', 'not_a_page', 'command_staff']));

        $reply = AskAssistant::call(actor: $this->trooper, question: 'Where is the admin area?');

        $this->assertSame(['command_staff'], array_column($reply->pages, 'key'));
        $enum = $this->claude->requests[0]['output_config']['format']['schema']['properties']['pages']['items']['enum'];
        $this->assertNotContains('admin_dashboard', $enum);
        $this->assertContains('service_record', $enum);
    }

    public function test_records_tokens_and_cost_for_the_day(): void
    {
        $this->claude->queue(
            FakeClaudeClient::toolCall('get_tracker_rules', ['topic' => 'troop_counting']),
            FakeClaudeClient::answer('Only attended shifts count.', [], input: 1200, output: 60),
        );

        AskAssistant::call(actor: $this->trooper, question: 'How are troops counted?');

        $usage = AssistantUsage::where(AssistantUsage::TROOPER_ID, $this->trooper->id)->sole();
        $this->assertSame(1, $usage->questions);
        $this->assertSame(2000, $usage->input_tokens);
        $this->assertSame(100, $usage->output_tokens);
        // Sonnet 5.5: $2 in, $10 out per million tokens.
        $this->assertEqualsWithDelta(0.005, $usage->cost, 0.000001);
    }

    public function test_stops_answering_once_the_monthly_cap_is_reached(): void
    {
        $this->enableAssistant(['monthly_cap' => 1]);
        $other = Trooper::factory()->asMember()->create();
        AssistantUsage::create([
            AssistantUsage::TROOPER_ID => $other->id,
            AssistantUsage::USAGE_DATE => now()->startOfMonth(),
            AssistantUsage::COST => 1.0,
        ]);

        $reply = AskAssistant::call(actor: $this->trooper, question: 'Hello?');

        $this->assertSame(AskOutcome::PAUSED_FOR_MONTH, $reply->outcome);
        $this->assertSame([], $this->claude->requests);
    }

    public function test_last_months_spend_does_not_count_toward_the_cap(): void
    {
        $this->enableAssistant(['monthly_cap' => 1]);
        AssistantUsage::create([
            AssistantUsage::TROOPER_ID => $this->trooper->id,
            AssistantUsage::USAGE_DATE => now()->startOfMonth()->subDay(),
            AssistantUsage::COST => 5.0,
        ]);
        $this->claude->queue(FakeClaudeClient::answer('Yes.'));

        $this->assertSame(AskOutcome::ANSWERED, AskAssistant::call(actor: $this->trooper, question: 'Hi?')->outcome);
    }

    public function test_is_off_without_an_api_key_or_with_a_zero_cap(): void
    {
        // As if ANTHROPIC_API_KEY were unset when the plugin loaded its config
        config(['plugins.assistant.api_key' => null]);
        app(PluginManager::class)->rememberConfig('assistant', config('plugins.assistant'));
        $this->assertSame(AskOutcome::TURNED_OFF, AskAssistant::call(actor: $this->trooper, question: 'Hi?')->outcome);

        $this->enableAssistant(['monthly_cap' => 0]);
        $this->assertSame(AskOutcome::TURNED_OFF, AskAssistant::call(actor: $this->trooper, question: 'Hi?')->outcome);
        $this->assertSame([], $this->claude->requests);
    }

    public function test_limits_questions_per_day(): void
    {
        $this->enableAssistant(['questions_per_day' => 2]);
        AssistantUsage::create([
            AssistantUsage::TROOPER_ID => $this->trooper->id,
            AssistantUsage::USAGE_DATE => now()->startOfDay(),
            AssistantUsage::QUESTIONS => 2,
        ]);

        $reply = AskAssistant::call(actor: $this->trooper, question: 'Hi?');

        $this->assertSame(AskOutcome::TOO_MANY_TODAY, $reply->outcome);
    }

    public function test_limits_questions_per_minute(): void
    {
        $this->enableAssistant(['questions_per_minute' => 1]);
        $this->claude->queue(FakeClaudeClient::answer('One.'));

        AskAssistant::call(actor: $this->trooper, question: 'One?');
        $reply = AskAssistant::call(actor: $this->trooper, question: 'Two?');

        $this->assertSame(AskOutcome::TOO_MANY_PER_MINUTE, $reply->outcome);
        $this->assertCount(1, $this->claude->requests);
    }

    public function test_stops_calling_tools_after_the_last_round(): void
    {
        config(['plugins.assistant.max_tool_rounds' => 2]);
        $this->claude->queue(
            FakeClaudeClient::toolCall('search_faq', ['query' => 'a'], 'toolu_1'),
            FakeClaudeClient::toolCall('search_faq', ['query' => 'b'], 'toolu_2'),
            FakeClaudeClient::answer('Not in the FAQ.'),
        );

        $reply = AskAssistant::call(actor: $this->trooper, question: 'Something obscure?');

        $this->assertSame(AskOutcome::ANSWERED, $reply->outcome);
        $this->assertCount(3, $this->claude->requests);
        $this->assertArrayNotHasKey('tool_choice', $this->claude->requests[1]);
        $this->assertSame(['type' => 'none'], $this->claude->requests[2]['tool_choice']);
    }

    public function test_a_failed_request_still_records_what_was_spent(): void
    {
        $this->claude->queue(
            FakeClaudeClient::toolCall('search_faq', ['query' => 'x']),
            new RuntimeException('overloaded'),
        );

        $reply = AskAssistant::call(actor: $this->trooper, question: 'Hi?');

        $this->assertSame(AskOutcome::FAILED, $reply->outcome);
        $usage = AssistantUsage::where(AssistantUsage::TROOPER_ID, $this->trooper->id)->sole();
        $this->assertSame(800, $usage->input_tokens);
        $this->assertSame(1, $usage->questions);
    }

    public function test_a_declined_or_unreadable_answer_is_not_shown(): void
    {
        $this->claude->queue(
            ['stop_reason' => 'refusal', 'content' => [], 'usage' => []],
            ['stop_reason' => 'max_tokens', 'content' => [['type' => 'text', 'text' => '{"answer": "cut']], 'usage' => []],
        );

        $this->assertSame(AskOutcome::DECLINED, AskAssistant::call(actor: $this->trooper, question: 'A?')->outcome);
        $this->assertSame(AskOutcome::FAILED, AskAssistant::call(actor: $this->trooper, question: 'B?')->outcome);
    }
}
