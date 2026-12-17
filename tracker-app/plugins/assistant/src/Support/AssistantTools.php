<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Assistant\Support;

use App\Models\Trooper;
use stdClass;
use Throwable;
use TroopTracker\Plugins\Assistant\Messages\Queries\ExplainMemberSignUp;
use TroopTracker\Plugins\Assistant\Messages\Queries\GetMemberCostumes;
use TroopTracker\Plugins\Assistant\Messages\Queries\GetMemberSignUps;
use TroopTracker\Plugins\Assistant\Messages\Queries\GetTrackerRules;
use TroopTracker\Plugins\Assistant\Messages\Queries\SearchFaqs;

/**
 * The read-only tools Claude may call for one question, and running them. The FAQ and the
 * tracker's settings are the same for everyone. With $member (the site lets Ask read members'
 * own records, and they aren't a minor), three more tools read that member's own sign-ups and
 * costumes; none takes a trooper id, so they can't reach anyone else's.
 *
 * It remembers the events those tools returned, so the answer can link only to them.
 */
final class AssistantTools
{
    public const MEMBER_TOOLS = ['get_my_signups', 'explain_signup', 'get_my_costumes'];

    /** @var array<int, string> event id => name, from this question's tool results */
    private array $events = [];

    public function __construct(private readonly ?Trooper $member = null) {}

    public function readsMemberRecords(): bool
    {
        return $this->member !== null;
    }

    /**
     * @return array<int, string> Event id => name of the events this question's tools returned.
     */
    public function events(): array
    {
        return $this->events;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function definitions(): array
    {
        $tools = [
            self::tool(
                'search_faq',
                'Search this garrison\'s FAQ (the Help page). Use it for any how-to, where-is or '
                    .'policy question before answering. Returns up to 5 entries, best first. Search '
                    .'with a few plain keywords, for example "change costume".',
                ['query' => ['type' => 'string', 'description' => 'A few keywords.']],
            ),
            self::tool(
                'get_tracker_rules',
                'How this tracker is set up, from its live settings: how troops are counted and '
                    .'credited to clubs (troop_counting), which event types exist and which count '
                    .'(event_types), milestones and rank (milestones_and_rank), volunteer hours and '
                    .'charity (hours_and_charity), and sign-up statuses and limits (sign_ups). Use it '
                    .'for any question about how the tracker counts or decides something; the FAQ '
                    .'may not cover it, and these rules win over the FAQ.',
                ['topic' => ['type' => 'string', 'enum' => GetTrackerRules::TOPICS]],
            ),
        ];

        return $this->member === null ? $tools : [...$tools, ...self::memberToolDefinitions()];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function memberToolDefinitions(): array
    {
        return [
            self::tool(
                'get_my_signups',
                'The asking member\'s own sign-ups: the shifts they are signed up for from today on, '
                    .'and every shift of the last '.GetMemberSignUps::RECENT_DAYS.' days with its '
                    .'status (attended, no-show, cancelled, still waiting for their "Did you make '
                    .'it?" answer, and so on). Each has the event id, and says when its event type '
                    .'does not count as a troop.',
                [],
            ),
            self::tool(
                'explain_signup',
                'Where the asking member stands on one event, shift by shift, as the event page '
                    .'decides it: their sign-up and status (on stand-by: which limit is full and '
                    .'their place in line), or whether they can sign up and why not, and whether '
                    .'they would go on stand-by. Also its event type and whether it '
                    .'counts as a troop, which clubs can attend and which '
                    .'of theirs, and their costumes the event accepts. Use the event id from "Asked '
                    .'from" or from get_my_signups; never guess one.',
                ['event_id' => ['type' => 'integer', 'description' => 'The event id.']],
            ),
            self::tool(
                'get_my_costumes',
                'The asking member\'s own costumes, each with the clubs that approved it and the '
                    .'clubs still to approve it.',
                [],
            ),
        ];
    }

    /**
     * @param  array<string, array<string, mixed>>  $properties
     * @return array<string, mixed>
     */
    private static function tool(string $name, string $description, array $properties): array
    {
        return [
            'name' => $name,
            'description' => $description,
            'strict' => true,
            'input_schema' => [
                'type' => 'object',
                'properties' => $properties === [] ? new stdClass : $properties,
                'required' => array_keys($properties),
                'additionalProperties' => false,
            ],
        ];
    }

    /**
     * Runs every tool call in one response; all results go back in a single user turn. A call
     * already made earlier in the question (same tool, same input) isn't run again: its result
     * says to use the one above, so Claude moves on to answering.
     *
     * @param  array<int, array<string, mixed>>  $content  The assistant response's content blocks.
     * @param  array<string, true>  $made  The calls made so far for this question; updated.
     * @return list<array<string, mixed>>
     */
    public function run(array $content, array &$made = []): array
    {
        $results = [];

        foreach (self::calls($content) as $block)
        {
            $key = self::key($block);

            $results[] = isset($made[$key])
                ? [
                    'type' => 'tool_result',
                    'tool_use_id' => $block['id'],
                    'content' => 'You already looked this up; the result is above. Answer from it.',
                ]
                : $this->result($block);
            $made[$key] = true;
        }

        return $results;
    }

    /**
     * Identifies a call by its tool and input, to spot one made before.
     *
     * @param  array<string, mixed>  $block
     */
    public static function key(array $block): string
    {
        return $block['name'].' '.json_encode($block['input'] ?? null);
    }

    /**
     * The tool calls in a response's content blocks.
     *
     * @param  array<int, array<string, mixed>>  $content
     * @return list<array<string, mixed>>
     */
    public static function calls(array $content): array
    {
        return array_values(array_filter(
            $content,
            fn (array $block): bool => ($block['type'] ?? null) === 'tool_use',
        ));
    }

    /**
     * @param  array<string, mixed>  $block
     * @return array<string, mixed>
     */
    private function result(array $block): array
    {
        $input = is_array($block['input'] ?? null) ? $block['input'] : [];

        try
        {
            $text = match ($block['name'] ?? null)
            {
                'search_faq' => self::faq((string) ($input['query'] ?? '')),
                'get_tracker_rules' => GetTrackerRules::call(topic: (string) ($input['topic'] ?? '')),
                default => $this->memberTool((string) ($block['name'] ?? ''), $input),
            };
        }
        catch (Throwable $e)
        {
            report($e);
            $text = null;
        }

        return [
            'type' => 'tool_result',
            'tool_use_id' => $block['id'],
            'content' => $text ?? 'This tool is not available.',
            'is_error' => $text === null,
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function memberTool(string $name, array $input): ?string
    {
        if ($this->member === null)
        {
            return null;
        }

        return match ($name)
        {
            'get_my_signups' => $this->json($this->signUps()),
            'explain_signup' => $this->explain((int) ($input['event_id'] ?? 0)),
            'get_my_costumes' => $this->json(GetMemberCostumes::call(actor: $this->member)),
            default => null,
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function signUps(): array
    {
        $sign_ups = GetMemberSignUps::call(actor: $this->member);

        foreach ([...$sign_ups['upcoming'], ...$sign_ups['recent']] as $row)
        {
            $this->events[$row['event_id']] = $row['event'];
        }

        return $sign_ups;
    }

    private function explain(int $event_id): string
    {
        $explanation = ExplainMemberSignUp::call(actor: $this->member, event_id: $event_id);

        if ($explanation === null)
        {
            return 'There is no event with that id that this member can see.';
        }

        $this->events[$explanation['event_id']] = $explanation['event'];

        return $this->json($explanation);
    }

    /**
     * @param  array<mixed>  $data
     */
    private function json(array $data): string
    {
        return json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    private static function faq(string $query): string
    {
        $hits = SearchFaqs::call(query: $query);

        if ($hits === [])
        {
            return 'No FAQ entry matches. Try other keywords, or say the FAQ does not cover it.';
        }

        return implode("\n\n", array_map(
            fn (array $hit): string => "## {$hit['title']} ({$hit['section']})\n{$hit['answer']}",
            $hits,
        ));
    }
}
