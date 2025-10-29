<?php
declare(strict_types=1);

namespace App\Http\Requests\Api\Runner;

use App\Models\Quiz;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitStepRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $slug = (string) $this->route('slug');
        $index = (int) $this->route('index');
        $quiz = Quiz::query()->where('slug', $slug)->first();

        $base = [
            'submission_id' => ['required', 'integer', 'exists:submissions,id'],
            'action' => ['nullable', Rule::in(['skip'])],
        ];

        if (!$quiz) {
            return $base; // will 404 in controller
        }

        $ordered = $quiz->orderedQuestions();
        $question = $ordered[$index - 1] ?? null;
        if (!$question) {
            return $base;
        }

        if ($this->input('action') === 'skip') {
            return $base;
        }

        if ($question->type === 'input') {
            return $base + [
                'value' => ['required', 'string'],
            ];
        }

        if ($question->type === 'single_choice') {
            $values = $question->questionChoices()->pluck('value')->all();
            return $base + [
                'choice' => ['required', Rule::in($values)],
            ];
        }

        if ($question->type === 'multi_choice') {
            $values = $question->questionChoices()->pluck('value')->all();
            return $base + [
                'choices' => ['required', 'array', 'min:1'],
                'choices.*' => [Rule::in($values)],
            ];
        }

        return $base;
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            if ($this->input('action') !== 'skip') {
                return;
            }
            $slug = (string) $this->route('slug');
            $index = (int) $this->route('index');
            $quiz = Quiz::query()->where('slug', $slug)->first();
            if (!$quiz) {
                return;
            }
            $ordered = $quiz->orderedQuestions();
            $question = $ordered[$index - 1] ?? null;
            if ($question && ($question->is_required || !$question->skippable)) {
                $validator->errors()->add('action', 'This question cannot be skipped.');
            }
        });
    }
}


