<?php
declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Runner\BackRequest;
use App\Http\Requests\Api\Runner\BeginQuizRequest;
use App\Http\Requests\Api\Runner\FinishRequest;
use App\Http\Requests\Api\Runner\SubmitStepRequest;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\Submission;
use App\Services\QuizService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use OpenApi\Annotations as OA;

/**
 * @OA\Tag(name="Run")
 */
class RunnerController extends Controller
{
    public function __construct(private readonly QuizService $quizService)
    {
    }
    /**
     * Begin a quiz session
     *
     * @OA\Post(
     *   path="/api/quizzes/{slug}/begin",
     *   tags={"Run"},
     *   summary="Create or fetch a submission",
     *   @OA\Parameter(name="slug", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\RequestBody(
     *     required=false,
     *     @OA\JsonContent(
     *       type="object",
     *       @OA\Property(property="session_id", type="string", format="uuid", nullable=true)
     *     )
     *   ),
     *   @OA\Response(
     *     response=200,
     *     description="Submission info",
     *     @OA\JsonContent(ref="#/components/schemas/BeginResponse")
     *   )
     * )
     */
    public function begin(BeginQuizRequest $request, string $slug): JsonResponse
    {
        $quiz = Quiz::query()->where('slug', $slug)->firstOrFail();
        $total = $quiz->totalSteps();

        $sessionId = $request->validated()['session_id'] ?? (string) Str::uuid();

        $submission = Submission::query()->firstOrCreate(
            ['quiz_id' => $quiz->id, 'session_id' => $sessionId],
            ['current_index' => 1]
        );

        return response()->json([
            'data' => [
                'submission_id' => $submission->id,
                'total_steps' => $total,
                'current_index' => $submission->current_index,
                'session_id' => $sessionId,
            ],
        ]);
    }

    /**
     * Get a quiz step
     *
     * @OA\Get(
     *   path="/api/quizzes/{slug}/step/{index}",
     *   tags={"Run"},
     *   summary="Fetch step payload",
     *   @OA\Parameter(name="slug", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Parameter(name="index", in="path", required=true, @OA\Schema(type="integer", minimum=1)),
     *   @OA\Response(
     *     response=200,
     *     description="Step payload",
     *     @OA\JsonContent(ref="#/components/schemas/StepResponse")
     *   )
     * )
     */
    public function getStep(string $slug, int $index): JsonResponse
    {
        $quiz = $this->quizService->loadQuizWithStructure($slug);
        $ordered = $this->quizService->getFlattenedQuestionsWithIndices($quiz);
        $total = $ordered->count();
        if ($index < 1 || $index > $total) {
            abort(404, 'Step not found');
        }
        /** @var Question $question */
        $question = $ordered[$index - 1];

        $progress = $this->quizService->computeProgress($index, $total);

        return response()->json([
            'data' => [
                'section_title' => $question->section->title,
                'question' => [
                    'id' => $question->id,
                    'title' => $question->title,
                    'type' => $question->type,
                    'description' => $question->description,
                    'image_url' => $question->image_url,
                    'icon' => $question->icon,
                    'button_label' => $question->button_label,
                ],
                'choices' => $question->questionChoices->map(function ($c) {
                    return [
                        'id' => $c->id,
                        'label' => $c->label,
                        'value' => $c->value,
                        'description' => $c->description,
                        'image_url' => $c->image_url,
                        'icon' => $c->icon,
                    ];
                })->values(),
            ],
            'meta' => [
                'total' => $total,
                'index' => $index,
                'progress' => $progress,
            ],
            'ui' => $this->quizService->getUiHints($question),
        ]);
    }

    public function submitStep(SubmitStepRequest $request, string $slug, int $index): JsonResponse
    {
        $quiz = $this->quizService->loadQuizWithStructure($slug);
        $ordered = $this->quizService->getFlattenedQuestionsWithIndices($quiz);
        $total = $ordered->count();
        if ($index < 1 || $index > $total) {
            abort(404, 'Step not found');
        }
        /** @var Question $question */
        $question = $ordered[$index - 1];

        $data = $request->validated();
        $submissionId = (int) $data['submission_id'];
        $submission = Submission::query()->where('id', $submissionId)->where('quiz_id', $quiz->id)->firstOrFail();

        // Validate and store answer
        $this->quizService->validateAndStoreAnswer($submission, $question, $data);

        $nextIndex = $index < $total ? $index + 1 : $index;

        if ($nextIndex !== $submission->current_index) {
            $submission->update(['current_index' => $nextIndex]);
        }

        return response()->json([
            'data' => [
                'next_index' => $nextIndex,
            ],
            'ui' => [
                'auto_advance' => (bool) $question->auto_advance,
            ],
        ]);
    }

    public function back(BackRequest $request, string $slug): JsonResponse
    {
        $quiz = $this->quizService->loadQuizWithStructure($slug);
        $ordered = $this->quizService->getFlattenedQuestionsWithIndices($quiz);
        $currentIndex = (int) $request->validated()['current_index'];
        $prevIndex = max(1, $currentIndex - 1);
        /** @var Question|null $prevQuestion */
        $prevQuestion = $ordered[$prevIndex - 1] ?? null;
        if (!$prevQuestion) {
            abort(404, 'Previous step not found');
        }
        if (!$prevQuestion->back_enabled) {
            abort(422, 'Back is disabled for this step');
        }

        return response()->json(['data' => ['index' => $prevIndex]]);
    }

    public function finish(FinishRequest $request, string $slug)
    {
        $quiz = Quiz::query()->where('slug', $slug)->firstOrFail();
        $submissionId = (int) $request->validated()['submission_id'];
        $submission = Submission::query()->where('id', $submissionId)->where('quiz_id', $quiz->id)->firstOrFail();
        $submission->update(['finished_at' => now()]);
        return response()->json([], 204);
    }
}


