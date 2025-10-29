<?php
declare(strict_types=1);

namespace App\Http\Requests\Api\Runner;

use Illuminate\Foundation\Http\FormRequest;

class BeginQuizRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'session_id' => ['nullable', 'uuid'],
        ];
    }
}


