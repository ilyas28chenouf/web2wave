<?php
declare(strict_types=1);

namespace App\Http\Requests\Api\QuestionChoices;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreChoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $question = $this->route('question');
        $questionId = $question?->id;
        return [
            'label' => ['required', 'string', 'max:255'],
            'value' => [
                'required',
                'string',
                'max:255',
                $questionId ? Rule::unique('question_choices', 'value')->where('question_id', $questionId) : 'unique:question_choices,value',
            ],
            'description' => ['nullable', 'string'],
            'image_url' => ['nullable', 'string'],
            'icon' => ['nullable', 'string'],
            'position' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}


