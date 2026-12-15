<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Costumes\Commands;

use App\Models\Costume;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The costumes ticked on the costume list and the face character to give them all (blank clears
 * it).
 */
class AssignCostumeFaceCharacterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->is_administrator;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'costume_ids' => ['required', 'array', 'max:100'],
            'costume_ids.*' => [
                'integer',
                Rule::exists(Costume::class, Costume::ID)->whereNull(Costume::DELETED_AT),
            ],
            'face_character' => ['nullable', 'string', 'max:128'],
        ];
    }
}
