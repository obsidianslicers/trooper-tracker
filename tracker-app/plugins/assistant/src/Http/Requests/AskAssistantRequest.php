<?php

declare(strict_types=1);

namespace TroopTracker\Plugins\Assistant\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AskAssistantRequest extends FormRequest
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
        $max = (int) config('plugins.assistant.max_question_chars');

        return [
            'question' => ['required', 'string', 'max:'.$max],
            'history' => ['sometimes', 'array', 'max:10'],
            'history.*.question' => ['required', 'string', 'max:'.$max],
            'history.*.answer' => ['required', 'string', 'max:4000'],
            'page' => ['sometimes', 'nullable', 'string', 'max:500', 'starts_with:/'],
        ];
    }

    /**
     * @return list<array{question: string, answer: string}>
     */
    public function history(): array
    {
        return array_map(
            fn (array $exchange): array => [
                'question' => (string) $exchange['question'],
                'answer' => (string) $exchange['answer'],
            ],
            array_values($this->validated('history', [])),
        );
    }
}
