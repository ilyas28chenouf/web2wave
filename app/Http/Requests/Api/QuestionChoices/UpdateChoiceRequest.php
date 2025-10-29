<?php
declare(strict_types=1);

namespace App\Http\Requests\Api\QuestionChoices;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateChoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $choice = $this->route('choice');
        $choiceId = $choice?->id;
        $questionId = $choice?->question_id;
        return [
            'label' => ['sometimes', 'string', 'max:255'],
            'value' => [
                'sometimes',
                'string',
                'max:255',
                $choiceId ? Rule::unique('question_choices', 'value')->ignore($choiceId)->where('question_id', $questionId) : 'unique:question_choices,value',
            ],
            'description' => ['nullable', 'string'],
            'image_url' => ['nullable', 'string'],
            'icon' => ['nullable', 'string'],
            'position' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}


