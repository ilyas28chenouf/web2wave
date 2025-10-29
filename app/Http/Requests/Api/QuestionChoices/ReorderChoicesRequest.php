<?php
declare(strict_types=1);

namespace App\Http\Requests\Api\QuestionChoices;

use Illuminate\Foundation\Http\FormRequest;

class ReorderChoicesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'order' => ['required', 'array', 'min:1'],
            'order.*' => ['integer', 'distinct'],
        ];
    }
}


