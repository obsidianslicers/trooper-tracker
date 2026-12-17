<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Assistant\Http\Controllers\Commands;

use App\Http\Controllers\Controller;
use Symfony\Component\HttpFoundation\StreamedResponse;
use TroopTracker\Plugins\Assistant\Enums\AskOutcome;
use TroopTracker\Plugins\Assistant\Http\Requests\AskAssistantRequest;
use TroopTracker\Plugins\Assistant\Messages\Commands\AskAssistant;
use TroopTracker\Plugins\Assistant\Support\AssistantReply;

/**
 * Answers one question from the Ask drawer as a server-sent event stream, in the format Laravel's
 * response()->eventStream() writes (so @laravel/stream-svelte reads it): a "status" event each
 * time Ask looks something up, a "delta" event for each piece of the answer as Claude writes it,
 * then one "done" event with the final reply, then the "</stream>" end marker.
 *
 * Written by hand rather than with eventStream(), which needs a generator: the answer arrives
 * through a callback from inside the tool loop.
 */
class AskAssistantController extends Controller
{
    public function __invoke(AskAssistantRequest $request): StreamedResponse
    {
        $trooper = $request->user();
        $question = trim($request->validated('question'));
        $history = $request->history();
        $page = $request->validated('page');

        return response()->stream(function () use ($trooper, $question, $history, $page): void
        {
            // Finish the question even if the member closes the page, so its cost is recorded.
            ignore_user_abort(true);

            $reply = AskAssistant::call(
                actor: $trooper,
                question: $question,
                history: $history,
                page: $page,
                on_answer_text: fn (string $text) => $this->send('delta', ['text' => $text]),
                on_lookup: fn (string $tool, array $input) => $this->send(
                    'status',
                    ['text' => $this->lookup($tool, $input)],
                    (int) config('plugins.assistant.stream_padding'),
                ),
            );

            $this->send('done', $this->payload($reply));
            $this->send('update', '</stream>');
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    /**
     * $padding bytes of blank comment after the event push it through a host's output buffer
     * (config "stream_padding"); readers skip a frame with no data.
     *
     * @param  array<string, mixed>|string  $data
     */
    private function send(string $event, array|string $data, int $padding = 0): void
    {
        if (connection_aborted())
        {
            return;
        }

        echo "event: {$event}\n";
        echo 'data: '.(is_string($data) ? $data : json_encode($data, JSON_THROW_ON_ERROR))."\n\n";

        if ($padding > 0)
        {
            echo ':'.str_repeat(' ', $padding)."\n\n";
        }

        if (ob_get_level() > 0)
        {
            ob_flush();
        }

        flush();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(AssistantReply $reply): array
    {
        if ($reply->outcome === AskOutcome::ANSWERED)
        {
            return [
                'status' => $reply->outcome->value,
                'answer' => $reply->answer,
                'pages' => $reply->pages,
            ];
        }

        return [
            'status' => $reply->outcome->value,
            'message' => $this->message($reply->outcome),
        ];
    }

    /**
     * What the drawer shows while a tool runs.
     *
     * @param  array<string, mixed>  $input
     */
    private function lookup(string $tool, array $input): string
    {
        return match ($tool === 'get_tracker_rules' ? ($input['topic'] ?? null) : $tool)
        {
            'search_faq' => __('assistant::assistant.Searching the Help page...'),
            'troop_counting' => __('assistant::assistant.Checking how troops are counted...'),
            'event_types' => __('assistant::assistant.Checking the event types...'),
            'milestones_and_rank' => __('assistant::assistant.Checking milestones and rank...'),
            'hours_and_charity' => __('assistant::assistant.Checking how hours and charity are counted...'),
            'sign_ups' => __('assistant::assistant.Checking the sign-up rules...'),
            'get_my_signups' => __('assistant::assistant.Checking your sign-ups...'),
            'explain_signup' => __('assistant::assistant.Checking that event...'),
            'get_my_costumes' => __('assistant::assistant.Checking your costumes...'),
            default => __('assistant::assistant.Looking that up...'),
        };
    }

    private function message(AskOutcome $outcome): string
    {
        return match ($outcome)
        {
            AskOutcome::TURNED_OFF => __('assistant::assistant.Ask is turned off right now. The Help page has answers to common questions.'),
            AskOutcome::PAUSED_FOR_MONTH => __('assistant::assistant.Ask is resting until the 1st of next month. The Help page has answers to common questions.'),
            AskOutcome::TOO_MANY_PER_MINUTE => __('assistant::assistant.That was a lot of questions at once. Wait a minute, then ask again.'),
            AskOutcome::TOO_MANY_TODAY => __('assistant::assistant.You have asked as many questions as Ask answers in a day. Try again tomorrow, or look on the Help page.'),
            AskOutcome::DECLINED => __('assistant::assistant.Sorry, Ask can\'t help with that. Try asking about the tracker in a different way.'),
            default => __('assistant::assistant.Ask couldn\'t answer just now. Please try again in a moment.'),
        };
    }
}
