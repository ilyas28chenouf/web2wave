<?php
declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Quizzes\StoreQuizRequest;
use App\Http\Requests\Api\Quizzes\UpdateQuizRequest;
use App\Models\Quiz;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Annotations as OA;

/**
 * @OA\Tag(
 *   name="Admin",
 *   description="Admin endpoints for managing quizzes"
 * )
 */
class QuizzesController extends Controller
{
    /**
     * List quizzes (with optional is_active filter & pagination)
     *
     * @OA\Get(
     *   path="/api/admin/quizzes",
     *   tags={"Admin"},
     *   summary="List quizzes",
     *   @OA\Parameter(
     *     name="is_active",
     *     in="query",
     *     required=false,
     *     description="Filter by active flag (true/false)",
     *     @OA\Schema(type="boolean", nullable=true)
     *   ),
     *   @OA\Parameter(
     *     name="page",
     *     in="query",
     *     required=false,
     *     description="Page number (1..)",
     *     @OA\Schema(type="integer", default=1, minimum=1)
     *   ),
     *   @OA\Parameter(
     *     name="per_page",
     *     in="query",
     *     required=false,
     *     description="Items per page (max 100)",
     *     @OA\Schema(type="integer", default=20, minimum=1, maximum=100)
     *   ),
     *   @OA\Response(
     *     response=200,
     *     description="OK",
     *     @OA\JsonContent(
     *       @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Quiz")),
     *       @OA\Property(property="meta", type="object",
     *         @OA\Property(property="current_page", type="integer"),
     *         @OA\Property(property="per_page", type="integer"),
     *         @OA\Property(property="total", type="integer"),
     *         @OA\Property(property="last_page", type="integer")
     *       )
     *     )
     *   )
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $query = Quiz::query();

        if ($request->has('is_active')) {
            $value = filter_var(
                $request->query('is_active'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE
            );
            if ($value !== null) {
                $query->where('is_active', $value);
            }
        }

        $perPage = (int) $request->query('per_page', 20);
        if ($perPage < 1) $perPage = 1;
        if ($perPage > 100) $perPage = 100;

        $paginator = $query->orderByDesc('id')->paginate($perPage);

        return response()->json([
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
                'last_page'    => $paginator->lastPage(),
            ],
        ]);
    }

    /**
     * Create a quiz
     *
     * @OA\Post(
     *   path="/api/admin/quizzes",
     *   tags={"Admin"},
     *   summary="Create quiz",
     *   @OA\RequestBody(
     *     required=true,
     *     @OA\JsonContent(
     *       required={"title","slug"},
     *       @OA\Property(property="title", type="string", example="Onboarding Quiz"),
     *       @OA\Property(property="slug", type="string", example="onboarding"),
     *       @OA\Property(property="description", type="string", nullable=true),
     *       @OA\Property(property="is_active", type="boolean", example=true)
     *     )
     *   ),
     *   @OA\Response(
     *     response=201,
     *     description="Created",
     *     @OA\JsonContent(@OA\Property(property="data", ref="#/components/schemas/Quiz"))
     *   )
     * )
     */
    public function store(StoreQuizRequest $request): JsonResponse
    {
        $quiz = Quiz::query()->create($request->validated());

        return response()->json(['data' => $quiz], 201);
    }

    /**
     * Show a quiz (with nested sections -> questions -> choices)
     *
     * @OA\Get(
     *   path="/api/admin/quizzes/{quiz}",
     *   tags={"Admin"},
     *   summary="Show quiz with nested structure",
     *   @OA\Parameter(
     *     name="quiz",
     *     in="path",
     *     required=true,
     *     @OA\Schema(type="integer")
     *   ),
     *   @OA\Response(
     *     response=200,
     *     description="OK",
     *     @OA\JsonContent(@OA\Property(property="data", ref="#/components/schemas/Quiz"))
     *   )
     * )
     */
    public function show(Quiz $quiz): JsonResponse
    {
        // Adjust relation names if yours differ, e.g. 'questionChoices' vs 'choices'
        $quiz->load(['sections.questions.questionChoices']);

        return response()->json(['data' => $quiz]);
    }

    /**
     * Update a quiz
     *
     * @OA\Patch(
     *   path="/api/admin/quizzes/{quiz}",
     *   tags={"Admin"},
     *   summary="Update quiz",
     *   @OA\Parameter(
     *     name="quiz",
     *     in="path",
     *     required=true,
     *     @OA\Schema(type="integer")
     *   ),
     *   @OA\RequestBody(
     *     @OA\JsonContent(
     *       @OA\Property(property="title", type="string", example="Onboarding v2"),
     *       @OA\Property(property="slug", type="string", example="onboarding"),
     *       @OA\Property(property="description", type="string", nullable=true),
     *       @OA\Property(property="is_active", type="boolean", example=true)
     *     )
     *   ),
     *   @OA\Response(
     *     response=200,
     *     description="OK",
     *     @OA\JsonContent(@OA\Property(property="data", ref="#/components/schemas/Quiz"))
     *   )
     * )
     */
    public function update(UpdateQuizRequest $request, Quiz $quiz): JsonResponse
    {
        $quiz->update($request->validated());

        return response()->json(['data' => $quiz]);
    }

    /**
     * Delete a quiz
     *
     * @OA\Delete(
     *   path="/api/admin/quizzes/{quiz}",
     *   tags={"Admin"},
     *   summary="Delete quiz",
     *   @OA\Parameter(
     *     name="quiz",
     *     in="path",
     *     required=true,
     *     @OA\Schema(type="integer")
     *   ),
     *   @OA\Response(response=204, description="Deleted")
     * )
     */
    public function destroy(Quiz $quiz): JsonResponse
    {
        $quiz->delete();

        return response()->json([], 204);
    }
}
