<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Assistant\Messages\Commands;

use Hyperdrive\Message;
use Illuminate\Support\Str;
use TroopTracker\Plugins\Assistant\Models\AssistantFeedback;
use TroopTracker\Plugins\Assistant\Support\AssistantSettings;

/**
 * Keeps a member's thumbs up or down on one answer, with the question and answer but not who
 * asked, so staff can see where the FAQ needs work.
 *
 * @method static void call(bool $is_helpful, string $question, string $answer)
 */
final class RecordAssistantFeedback extends Message
{
    public function __construct(
        private readonly bool $is_helpful,
        private readonly string $question,
        private readonly string $answer,
    ) {}

    public function handle(AssistantSettings $settings): void
    {
        AssistantFeedback::create([
            AssistantFeedback::IS_HELPFUL => $this->is_helpful,
            AssistantFeedback::QUESTION => Str::limit($this->question, 497),
            AssistantFeedback::ANSWER => Str::limit($this->answer, 4000),
            AssistantFeedback::MODEL => Str::limit($settings->model(), 61),
        ]);
    }
}
