<?php
declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Answer;
use App\Models\Quiz;
use App\Models\Submission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use OpenApi\Annotations as OA;

class SubmissionsController extends Controller
{
    /**
     * List submissions for a quiz specified by slug.
     * Supports filters: finished=1|0 (optional), q (search by id or session_id), and pagination (page, per_page).
     * Returns summarized submission rows containing id, quiz_id, slug, created_at, finished_at, steps, answers.
     *
     * @OA\Get(
     *   path="/api/admin/quizzes/{slug}/submissions",
     *   tags={"Admin"},
     *   summary="List submissions for a quiz",
     *   @OA\Parameter(name="slug", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Parameter(name="finished", in="query", required=false, description="1=finished only, 0=unfinished only", @OA\Schema(type="integer", enum={0,1})),
     *   @OA\Parameter(name="q", in="query", required=false, description="Search by id or session_id", @OA\Schema(type="string")),
     *   @OA\Parameter(name="page", in="query", required=false, @OA\Schema(type="integer", minimum=1, default=1)),
     *   @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer", minimum=1, maximum=100, default=20)),
     *   @OA\Response(
     *     response=200,
     *     description="OK",
     *     @OA\JsonContent(
     *       @OA\Property(property="data", type="array", @OA\Items(type="object")),
     *       @OA\Property(property="meta", type="object",
     *         @OA\Property(property="page", type="integer"),
     *         @OA\Property(property="per_page", type="integer"),
     *         @OA\Property(property="total", type="integer")
     *       )
     *     )
     *   )
     * )
     */
    public function indexByQuiz(string $slug, Request $request): JsonResponse
    {
        /** @var Quiz $quiz */
        $quiz = Quiz::query()->where('slug', $slug)->firstOrFail();

        $query = Submission::query()->where('quiz_id', $quiz->id);

        // finished filter: 1 => finished only, 0 => unfinished only
        if ($request->filled('finished')) {
            $finishedParam = (string) $request->query('finished');
            if ($finishedParam === '1') {
                $query->whereNotNull('finished_at');
            } elseif ($finishedParam === '0') {
                $query->whereNull('finished_at');
            }
        }

        // q filter: by numeric id or session_id partial
        if ($request->filled('q')) {
            $q = (string) $request->query('q');
            if (ctype_digit($q)) {
                $query->where('id', (int) $q);
            } else {
                // Postgres ILIKE for case-insensitive
                $query->where('session_id', 'ilike', '%' . str_replace(['%','_'], ['\\%','\\_'], $q) . '%');
            }
        }

        $perPage = (int) $request->query('per_page', 20);
        if ($perPage < 1) $perPage = 1;
        if ($perPage > 100) $perPage = 100;
        $page = (int) $request->query('page', 1);

        $paginator = $query
            ->withCount('answers')
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'page', $page);

        $steps = $quiz->totalSteps();

        $rows = collect($paginator->items())->map(function (Submission $s) use ($quiz, $steps) {
            return [
                'id' => $s->id,
                'quiz_id' => $s->quiz_id,
                'slug' => $quiz->slug,
                'created_at' => optional($s->created_at)->toIso8601String(),
                'finished_at' => optional($s->finished_at)->toIso8601String(),
                'steps' => $steps,
                'answers' => (int) ($s->answers_count ?? 0),
            ];
        })->values();

        return response()->json([
            'data' => $rows,
            'meta' => [
                'page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    /**
     * Show a single submission details with its quiz and normalized answers.
     * Each answer includes the canonical step index, question info, normalized values array, is_skipped, and created_at.
     *
     * @OA\Get(
     *   path="/api/admin/submissions/{id}",
     *   tags={"Admin"},
     *   summary="Get one submission details",
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *   @OA\Response(response=200, description="OK")
     * )
     */
    public function show(int $id): JsonResponse
    {
        /** @var Submission $submission */
        $submission = Submission::query()
            ->with('quiz')
            ->findOrFail($id);

        $quiz = $submission->quiz;

        // Build canonical question order mapping: question_id => global index
        $orderedQuestions = $quiz->orderedQuestions();
        $questionIndex = [];
        foreach ($orderedQuestions as $index => $question) {
            $questionIndex[(int) $question->id] = $index + 1; // 1-based
        }

        /** @var Collection<int, Answer> $answers */
        $answers = Answer::query()
            ->where('submission_id', $submission->id)
            ->with('question')
            ->get();

        $answerRows = $answers->map(function (Answer $a) use ($questionIndex) {
            $values = [];
            if (!$a->is_skipped) {
                if (!is_null($a->value_text)) {
                    $values = [$a->value_text];
                } elseif (!is_null($a->value_json)) {
                    if (is_array($a->value_json)) {
                        $values = array_values(array_map(static function ($v) { return is_scalar($v) ? (string) $v : json_encode($v); }, $a->value_json));
                    } else {
                        $values = [(string) $a->value_json];
                    }
                }
            }

            return [
                'index' => $questionIndex[(int) $a->question_id] ?? null,
                'question_id' => (int) $a->question_id,
                'title' => optional($a->question)->title,
                'type' => optional($a->question)->type,
                'is_skipped' => (bool) $a->is_skipped,
                'values' => $values,
                'created_at' => optional($a->created_at)->toIso8601String(),
            ];
        })->sortBy('index')->values();

        return response()->json([
            'data' => [
                'id' => $submission->id,
                'quiz' => [
                    'id' => $quiz->id,
                    'slug' => $quiz->slug,
                    'title' => $quiz->title,
                ],
                'created_at' => optional($submission->created_at)->toIso8601String(),
                'finished_at' => optional($submission->finished_at)->toIso8601String(),
                'answers' => $answerRows,
            ],
        ]);
    }
}



