<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Assistant\Messages\Commands;

use App\Models\Trooper;
use Closure;
use Hyperdrive\Contracts\Actor;
use Hyperdrive\Message;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Throwable;
use TroopTracker\Plugins\Assistant\Contracts\ClaudeClient;
use TroopTracker\Plugins\Assistant\Enums\AskOutcome;
use TroopTracker\Plugins\Assistant\Messages\Queries\GetAssistantMonthSpend;
use TroopTracker\Plugins\Assistant\Messages\Queries\GetMemberContext;
use TroopTracker\Plugins\Assistant\Models\AssistantUsage;
use TroopTracker\Plugins\Assistant\Support\AnswerStream;
use TroopTracker\Plugins\Assistant\Support\AssistantPrompt;
use TroopTracker\Plugins\Assistant\Support\AssistantReply;
use TroopTracker\Plugins\Assistant\Support\AssistantSettings;
use TroopTracker\Plugins\Assistant\Support\AssistantTools;
use TroopTracker\Plugins\Assistant\Support\ModelPricing;
use TroopTracker\Plugins\Assistant\Support\PageCatalogue;

/**
 * Answers one member question with Claude, which may search the FAQ and look up how this tracker
 * is set up before answering. Read-only. Besides the question and the last few exchanges of this
 * conversation, Claude is told only what fits the answer to the member and doesn't identify them
 * (GetMemberContext: role, clubs) and which page they asked from ($page, the drawer's path).
 * When the site lets Ask read members' own records (and the member isn't a minor), Claude also
 * gets tools that read this member's sign-ups and costumes, and the event of the page asked
 * from; the answer may then link to events, but only ones those tools returned.
 *
 * Spend guardrails, in order: the plugin's monthly cap, a per-minute and a per-day limit per
 * trooper, a short answer (max_tokens) and a fixed number of tool rounds. Every response's tokens
 * are added to the trooper's usage row, even when the question then fails.
 *
 * With $on_answer_text, Claude's replies are streamed and the answer text is passed on as it is
 * written, so the drawer can show it right away. The returned reply is the final word: links are
 * only known at the end, and a reply that fails or is declined after some text replaces it.
 * $on_lookup hears about each tool call before it runs, so the drawer can say what Ask is doing.
 *
 * @method static AssistantReply call(Actor $actor, string $question, array $history = [], ?string $page = null, ?Closure $on_answer_text = null, ?Closure $on_lookup = null)
 */
final class AskAssistant extends Message
{
    /** @var array{input: int, output: int, cache_read: int, cache_write: int} */
    private array $tokens = ['input' => 0, 'output' => 0, 'cache_read' => 0, 'cache_write' => 0];

    private float $cost = 0.0;

    /**
     * @param  Actor&Trooper  $actor
     * @param  list<array{question: string, answer: string}>  $history  Earlier exchanges, oldest first.
     * @param  string|null  $page  The path of the page the member asked from.
     * @param  (Closure(string): void)|null  $on_answer_text  Receives the answer text as it streams.
     * @param  (Closure(string, array<string, mixed>): void)|null  $on_lookup  Gets each tool call.
     */
    public function __construct(
        private readonly Actor $actor,
        private readonly string $question,
        private readonly array $history = [],
        private readonly ?string $page = null,
        private readonly ?Closure $on_answer_text = null,
        private readonly ?Closure $on_lookup = null,
    ) {}

    public function handle(AssistantSettings $settings, ClaudeClient $claude): AssistantReply
    {
        $refusal = $this->refusal($settings);

        if ($refusal !== null)
        {
            return AssistantReply::of($refusal);
        }

        $pages = PageCatalogue::for($this->actor);
        $tools = new AssistantTools($settings->readsRecordsOf($this->actor) ? $this->actor : null);

        try
        {
            $response = $this->converse($claude, $settings->model(), $pages, $tools);
        }
        catch (Throwable $e)
        {
            Log::warning('Ask: Claude request failed', ['trooper_id' => $this->actor->id, 'error' => $e->getMessage()]);
            $response = null;
        }
        finally
        {
            RecordAssistantUsage::call(trooper: $this->actor, tokens: $this->tokens, cost: $this->cost);
        }

        return $this->reply($response, $pages, $tools);
    }

    private function refusal(AssistantSettings $settings): ?AskOutcome
    {
        if ($settings->apiKey() === null || $settings->monthlyCap() <= 0)
        {
            return AskOutcome::TURNED_OFF;
        }

        if (GetAssistantMonthSpend::call() >= $settings->monthlyCap())
        {
            return AskOutcome::PAUSED_FOR_MONTH;
        }

        $minute_key = 'assistant:minute:'.$this->actor->id;

        if (RateLimiter::tooManyAttempts($minute_key, $settings->questionsPerMinute()))
        {
            return AskOutcome::TOO_MANY_PER_MINUTE;
        }

        if ($this->questionsToday() >= $settings->questionsPerDay())
        {
            return AskOutcome::TOO_MANY_TODAY;
        }

        RateLimiter::hit($minute_key, 60);

        return null;
    }

    private function questionsToday(): int
    {
        return (int) AssistantUsage::query()
            ->where(AssistantUsage::TROOPER_ID, $this->actor->id)
            ->whereDate(AssistantUsage::USAGE_DATE, now()->toDateString())
            ->value(AssistantUsage::QUESTIONS);
    }

    /**
     * The tool loop. Returns Claude's last response.
     *
     * @param  array<string, array{label: string, notes: string, url: string, route: string}>  $pages
     * @return array<string, mixed>
     */
    private function converse(ClaudeClient $claude, string $model, array $pages, AssistantTools $tools): array
    {
        $prompt = new AssistantPrompt($pages, $model, $this->member($pages, $tools), $tools);
        $messages = $prompt->messages($this->history, $this->question);
        $max_rounds = (int) config('plugins.assistant.max_tool_rounds');
        $made = [];

        for ($round = 0; ; $round++)
        {
            $response = $claude->send(
                $prompt->request($messages, last_round: $round >= $max_rounds),
                $this->answerTextRelay(),
            );
            $this->count($model, $response['usage'] ?? []);

            if (($response['stop_reason'] ?? null) !== 'tool_use' || $round >= $max_rounds)
            {
                return $response;
            }

            foreach (AssistantTools::calls($response['content']) as $call)
            {
                if (!isset($made[AssistantTools::key($call)]))
                {
                    $this->on_lookup?->__invoke($call['name'], (array) ($call['input'] ?? []));
                }
            }

            $messages[] = ['role' => 'assistant', 'content' => $response['content']];
            $messages[] = ['role' => 'user', 'content' => $tools->run($response['content'], $made)];
        }
    }

    /**
     * @param  array<string, array{label: string, notes: string, url: string, route: string}>  $pages
     * @return array<string, mixed>
     */
    private function member(array $pages, AssistantTools $tools): array
    {
        return GetMemberContext::call(actor: $this->actor) + [
            'page' => $this->page === null ? null : PageCatalogue::forPath($pages, $this->page),
            'event_id' => $tools->readsMemberRecords() ? $this->pageEventId() : null,
        ];
    }

    /**
     * The event of the page asked from, when it is an event's page (or a tab of it).
     */
    private function pageEventId(): ?int
    {
        if ($this->page === null)
        {
            return null;
        }

        try
        {
            $route = Route::getRoutes()->match(Request::create($this->page));
        }
        catch (Throwable)
        {
            return null;
        }

        $event = $route->parameter('event');

        return str_starts_with((string) $route->getName(), 'events.') && is_numeric($event)
            ? (int) $event
            : null;
    }

    /**
     * A fresh decoder per response, so text from a round that ends in a tool call can't run into
     * the next one.
     *
     * @return (Closure(string): void)|null
     */
    private function answerTextRelay(): ?Closure
    {
        if ($this->on_answer_text === null)
        {
            return null;
        }

        $stream = new AnswerStream;

        return function (string $delta) use ($stream): void
        {
            $text = $stream->push($delta);

            if ($text !== '')
            {
                ($this->on_answer_text)($text);
            }
        };
    }

    /**
     * @param  array<string, mixed>  $usage
     */
    private function count(string $model, array $usage): void
    {
        foreach (ModelPricing::tokens($usage) as $kind => $tokens)
        {
            $this->tokens[$kind] += $tokens;
        }

        $this->cost += ModelPricing::cost($model, $usage);
    }

    /**
     * @param  array<string, mixed>|null  $response
     * @param  array<string, array{label: string, notes: string, url: string, route: string}>  $pages
     */
    private function reply(?array $response, array $pages, AssistantTools $tools): AssistantReply
    {
        if ($response === null)
        {
            return AssistantReply::of(AskOutcome::FAILED);
        }

        if (($response['stop_reason'] ?? null) === 'refusal')
        {
            return AssistantReply::of(AskOutcome::DECLINED);
        }

        $parsed = AssistantPrompt::parseAnswer($response['content'] ?? []);

        if ($parsed === null)
        {
            Log::warning('Ask: unreadable answer', ['stop_reason' => $response['stop_reason'] ?? null]);

            return AssistantReply::of(AskOutcome::FAILED);
        }

        $links = $this->eventLinks($parsed['events'], $tools);

        foreach (array_unique($parsed['pages']) as $key)
        {
            if (isset($pages[$key]))
            {
                $links[] = ['key' => $key, 'label' => $pages[$key]['label'], 'url' => $pages[$key]['url']];
            }
        }

        return new AssistantReply(AskOutcome::ANSWERED, $parsed['answer'], array_slice($links, 0, 3));
    }

    /**
     * Buttons for the events the answer names, only those this question's tools returned: an id
     * Claude made up, or one from an earlier answer, gets no button.
     *
     * @param  list<int>  $event_ids
     * @return list<array{key: string, label: string, url: string}>
     */
    private function eventLinks(array $event_ids, AssistantTools $tools): array
    {
        $known = $tools->events();
        $links = [];

        foreach (array_slice(array_unique($event_ids), 0, 2) as $id)
        {
            if (isset($known[$id]))
            {
                $links[] = [
                    'key' => "event-{$id}",
                    'label' => $known[$id],
                    'url' => route('events.display', ['event' => $id]),
                ];
            }
        }

        return $links;
    }
}
