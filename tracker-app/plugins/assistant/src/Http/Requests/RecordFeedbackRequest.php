<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Assistant\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RecordFeedbackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'is_helpful' => ['required', 'boolean'],
            'question' => ['required', 'string', 'max:'.(int) config('plugins.assistant.max_question_chars')],
            'answer' => ['required', 'string', 'max:4000'],
        ];
    }
}
