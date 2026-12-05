<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Assistant\Http\Controllers\Commands;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use TroopTracker\Plugins\Assistant\Http\Requests\RecordFeedbackRequest;
use TroopTracker\Plugins\Assistant\Messages\Commands\RecordAssistantFeedback;

/**
 * Saves a thumbs up or down from the Ask drawer.
 */
class RecordFeedbackController extends Controller
{
    public function __invoke(RecordFeedbackRequest $request): Response
    {
        RecordAssistantFeedback::call(
            is_helpful: $request->boolean('is_helpful'),
            question: $request->validated('question'),
            answer: $request->validated('answer'),
        );

        return response()->noContent();
    }
}
