<?php
declare(strict_types=1);

namespace App\Http\Requests\Api\Questions;

use Illuminate\Foundation\Http\FormRequest;

class UpdateQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'max:255'],
            'type' => ['sometimes', 'in:info,input,single_choice,multi_choice'],
            'description' => ['nullable', 'string'],
            'image_url' => ['nullable', 'string'],
            'icon' => ['nullable', 'string'],
            'button_label' => ['nullable', 'string', 'max:255'],
            'auto_advance' => ['sometimes', 'boolean'],
            'is_required' => ['sometimes', 'boolean'],
            'skippable' => ['sometimes', 'boolean'],
            'back_enabled' => ['sometimes', 'boolean'],
            'position' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}


