<?php
declare(strict_types=1);

namespace App\Http\Requests\Api\Runner;

use Illuminate\Foundation\Http\FormRequest;

class FinishRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'submission_id' => ['required', 'integer', 'exists:submissions,id'],
        ];
    }
}


