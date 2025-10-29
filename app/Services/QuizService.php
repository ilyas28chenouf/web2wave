<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Answer;
use App\Models\Question;
use App\Models\QuestionChoice;
use App\Models\Quiz;
use App\Models\Submission;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuizService
{
	/**
	 * Load a quiz by slug with sections → questions → choices eagerly loaded and ordered by position.
	 *
	 * @param string $slug
	 * @return Quiz
	 * @throws ModelNotFoundException
	 */
	public function loadQuizWithStructure(string $slug): Quiz
	{
		/** @var Quiz $quiz */
		$quiz = Quiz::query()
			->where('slug', $slug)
			->with([
				'sections' => function ($sectionQuery) {
					$sectionQuery->orderBy('position')->with([
						'questions' => function ($questionQuery) {
							$questionQuery->orderBy('position')->with([
								'questionChoices' => function ($choiceQuery) {
									$choiceQuery->orderBy('position');
								},
							]);
						},
					]);
				}
			])
			->firstOrFail();

		return $quiz;
	}

	/**
	 * Return a flattened, ordered list of questions with a 1-based global_index attribute set on each.
	 * The question's owning section relation is attached for convenience.
	 *
	 * @param Quiz $quiz
	 * @return Collection<int, Question>
	 */
	public function getFlattenedQuestionsWithIndices(Quiz $quiz): Collection
	{
		$sections = $quiz->sections;
		$orderedQuestions = $sections->flatMap(function ($section) {
			/** @var Collection<int, Question> $questions */
			$questions = $section->questions;
			return $questions->map(function (Question $question) use ($section) {
				$question->setRelation('section', $section);
				return $question;
			});
		})->values();

		return $orderedQuestions->map(function (Question $question, int $index) {
			$question->setAttribute('global_index', $index + 1);
			return $question;
		});
	}

	/**
	 * Compute progress percentage given the 1-based index and total number of steps.
	 * Uses floor((index - 1) / total * 100). Returns 0 if total <= 0.
	 *
	 * @param int $index 1-based index of current step
	 * @param int $total total number of steps
	 * @return int percentage 0..100
	 */
	public function computeProgress(int $index, int $total): int
	{
		if ($total <= 0) {
			return 0;
		}
		if ($index < 1) {
			$index = 1;
		}
		return (int) floor((($index - 1) / $total) * 100);
	}

	/**
	 * Extract UI hints from a question's fields for the client.
	 *
	 * @param Question $question
	 * @return array{auto_advance: bool, skippable: bool, back_enabled: bool, button_label: ?string}
	 */
	public function getUiHints(Question $question): array
	{
		return [
			'auto_advance' => (bool) $question->auto_advance,
			'skippable' => (bool) $question->skippable,
			'back_enabled' => (bool) $question->back_enabled,
			'button_label' => $question->button_label,
		];
	}

	/**
	 * Validate and store an answer for a given submission and question.
	 * Supports types: info, input, single_choice, multi_choice.
	 * Accepts skip via payload ['is_skipped' => true] or ['action' => 'skip'].
	 *
	 * For single_choice: accepts ['choice' => string value] or ['choice_id' => int].
	 * For multi_choice: accepts ['choices' => string[]] or ['choice_ids' => int[]].
	 * For input: accepts ['value' => string].
	 *
	 * @param Submission $submission
	 * @param Question $question
	 * @param array $payload
	 * @return Answer
	 * @throws ValidationException
	 */
	public function validateAndStoreAnswer(Submission $submission, Question $question, array $payload): Answer
	{
		$isSkipped = (!empty($payload['is_skipped']) && (bool) $payload['is_skipped'])
			|| (isset($payload['action']) && $payload['action'] === 'skip');

		if ($isSkipped) {
			if (!$question->skippable) {
				throw ValidationException::withMessages([
					'action' => ['This question cannot be skipped.'],
				]);
			}
			return $this->storeAnswer($submission, $question, null, null, true);
		}

		$type = (string) $question->type;
		$valueText = null;
		$valueJson = null;

		switch ($type) {
			case 'input':
				if (!array_key_exists('value', $payload)) {
					if ($question->is_required) {
						throw ValidationException::withMessages([
							'value' => ['This field is required.'],
						]);
					}
					$valueText = null;
					break;
				}
				$value = (string) $payload['value'];
				if ($question->is_required && trim($value) === '') {
					throw ValidationException::withMessages([
						'value' => ['This field is required.'],
					]);
				}
				$valueText = $value;
				break;

			case 'single_choice':
				$choiceValue = $this->resolveSingleChoiceValue($question, $payload);
				if ($question->is_required && ($choiceValue === null || $choiceValue === '')) {
					throw ValidationException::withMessages([
						'choice' => ['Please select an option.'],
					]);
				}
				$valueJson = $choiceValue;
				break;

			case 'multi_choice':
				$choiceValues = $this->resolveMultiChoiceValues($question, $payload);
				if ($question->is_required && (empty($choiceValues))) {
					throw ValidationException::withMessages([
						'choices' => ['Please select at least one option.'],
					]);
				}
				$valueJson = array_values($choiceValues);
				break;

			case 'info':
				// Informational step; no input necessary.
				$valueText = null;
				$valueJson = null;
				break;

			default:
				throw ValidationException::withMessages([
					'type' => ['Unsupported question type.'],
				]);
		}

		return $this->storeAnswer($submission, $question, $valueText, $valueJson, false);
	}

	/**
	 * Persist the answer record in a transaction.
	 *
	 * @param Submission $submission
	 * @param Question $question
	 * @param string|null $valueText
	 * @param mixed $valueJson
	 * @param bool $isSkipped
	 * @return Answer
	 */
	protected function storeAnswer(Submission $submission, Question $question, ?string $valueText, $valueJson, bool $isSkipped): Answer
	{
		return DB::transaction(function () use ($submission, $question, $valueText, $valueJson, $isSkipped) {
			return Answer::query()->updateOrCreate(
				[
					'submission_id' => $submission->id,
					'question_id' => $question->id,
				],
				[
					'value_text' => $valueText,
					'value_json' => $valueJson,
					'is_skipped' => $isSkipped,
				]
			);
		});
	}

	/**
	 * Resolve a single-choice selection to the canonical choice value string.
	 *
	 * @param Question $question
	 * @param array $payload
	 * @return string|null
	 * @throws ValidationException
	 */
	protected function resolveSingleChoiceValue(Question $question, array $payload): ?string
	{
		$question->loadMissing('questionChoices');
		/** @var Collection<int, QuestionChoice> $choices */
		$choices = $question->questionChoices;

		$byId = $choices->keyBy('id');
		$byValue = $choices->keyBy('value');

		if (array_key_exists('choice_id', $payload)) {
			$id = (int) $payload['choice_id'];
			$choice = $byId->get($id);
			if (!$choice) {
				throw ValidationException::withMessages([
					'choice_id' => ['Invalid choice.'],
				]);
			}
			return (string) $choice->value;
		}

		if (array_key_exists('choice', $payload)) {
			$value = (string) $payload['choice'];
			$choice = $byValue->get($value);
			if (!$choice) {
				throw ValidationException::withMessages([
					'choice' => ['Invalid choice.'],
				]);
			}
			return (string) $choice->value;
		}

		return null;
	}

	/**
	 * Resolve multi-choice selections to an array of canonical choice value strings.
	 *
	 * @param Question $question
	 * @param array $payload
	 * @return array<int, string>
	 * @throws ValidationException
	 */
	protected function resolveMultiChoiceValues(Question $question, array $payload): array
	{
		$question->loadMissing('questionChoices');
		/** @var Collection<int, QuestionChoice> $choices */
		$choices = $question->questionChoices;
		$byId = $choices->keyBy('id');
		$byValue = $choices->keyBy('value');

		$values = [];
		if (array_key_exists('choice_ids', $payload)) {
			$ids = (array) $payload['choice_ids'];
			foreach ($ids as $rawId) {
				$id = (int) $rawId;
				$choice = $byId->get($id);
				if (!$choice) {
					throw ValidationException::withMessages([
						'choice_ids' => ["Invalid choice id: {$id}"],
					]);
				}
				$values[] = (string) $choice->value;
			}
		}

		if (array_key_exists('choices', $payload)) {
			$providedValues = (array) $payload['choices'];
			foreach ($providedValues as $rawValue) {
				$value = (string) $rawValue;
				$choice = $byValue->get($value);
				if (!$choice) {
					throw ValidationException::withMessages([
						'choices' => ["Invalid choice value: {$value}"],
					]);
				}
				$values[] = (string) $choice->value;
			}
		}

		// Deduplicate while preserving order
		$values = array_values(array_unique($values));
		return $values;
	}
}



