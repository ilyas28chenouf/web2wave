<?php
declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\QuestionChoices\ReorderChoicesRequest;
use App\Http\Requests\Api\QuestionChoices\StoreChoiceRequest;
use App\Http\Requests\Api\QuestionChoices\UpdateChoiceRequest;
use App\Models\Question;
use App\Models\QuestionChoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use OpenApi\Annotations as OA;

/**
 * @OA\Tag(
 *   name="Admin",
 *   description="Admin endpoints for managing question choices"
 * )
 */
class QuestionsController extends Controller
{
    /**
     * Create a new choice for a question
     *
     * @OA\Post(
     *   path="/api/admin/questions/{question}/choices",
     *   tags={"Admin"},
     *   summary="Create a choice",
     *   @OA\Parameter(
     *     name="question",
     *     in="path",
     *     required=true,
     *     description="Question ID",
     *     @OA\Schema(type="integer")
     *   ),
     *   @OA\RequestBody(
     *     required=true,
     *     @OA\JsonContent(
     *       required={"label","value"},
     *       @OA\Property(property="label", type="string", example="iOS"),
     *       @OA\Property(property="value", type="string", example="ios"),
     *       @OA\Property(property="description", type="string", nullable=true),
     *       @OA\Property(property="image_url", type="string", nullable=true),
     *       @OA\Property(property="icon", type="string", nullable=true),
     *       @OA\Property(property="position", type="integer", nullable=true)
     *     )
     *   ),
     *   @OA\Response(
     *     response=201,
     *     description="Choice created",
     *     @OA\JsonContent(@OA\Property(property="data", ref="#/components/schemas/Choice"))
     *   )
     * )
     */
    public function store(StoreChoiceRequest $request, Question $question): JsonResponse
    {
        $data = $request->validated();
        $data['question_id'] = $question->id;

        // Auto-assign position if not provided
        if (!array_key_exists('position', $data) || $data['position'] === null) {
            $data['position'] = (int) QuestionChoice::query()
                ->where('question_id', $question->id)
                ->max('position') + 1;
        }

        $choice = QuestionChoice::query()->create($data);

        return response()->json(['data' => $choice], 201);
    }

    /**
     * Update an existing choice
     *
     * @OA\Patch(
     *   path="/api/admin/choices/{choice}",
     *   tags={"Admin"},
     *   summary="Update a choice",
     *   @OA\Parameter(
     *     name="choice",
     *     in="path",
     *     required=true,
     *     description="Choice ID",
     *     @OA\Schema(type="integer")
     *   ),
     *   @OA\RequestBody(
     *     @OA\JsonContent(
     *       @OA\Property(property="label", type="string", example="Android"),
     *       @OA\Property(property="value", type="string", example="android"),
     *       @OA\Property(property="description", type="string", nullable=true),
     *       @OA\Property(property="image_url", type="string", nullable=true),
     *       @OA\Property(property="icon", type="string", nullable=true),
     *       @OA\Property(property="position", type="integer", nullable=true)
     *     )
     *   ),
     *   @OA\Response(
     *     response=200,
     *     description="Choice updated",
     *     @OA\JsonContent(@OA\Property(property="data", ref="#/components/schemas/Choice"))
     *   )
     * )
     */
    public function update(UpdateChoiceRequest $request, QuestionChoice $choice): JsonResponse
    {
        $choice->update($request->validated());

        return response()->json(['data' => $choice]);
    }

    /**
     * Delete a choice
     *
     * @OA\Delete(
     *   path="/api/admin/choices/{choice}",
     *   tags={"Admin"},
     *   summary="Delete a choice",
     *   @OA\Parameter(
     *     name="choice",
     *     in="path",
     *     required=true,
     *     description="Choice ID",
     *     @OA\Schema(type="integer")
     *   ),
     *   @OA\Response(response=204, description="Deleted successfully")
     * )
     */
    public function destroy(QuestionChoice $choice): JsonResponse
    {
        $choice->delete();

        return response()->json([], 204);
    }

    /**
     * Reorder choices within a question
     *
     * Accepts either:
     * - {"order":[3,1,2]} (simple array of choice IDs)
     * - {"items":[{"id":3,"position":1},{"id":1,"position":2}]}
     *
     * @OA\Post(
     *   path="/api/admin/questions/{question}/choices/reorder",
     *   tags={"Admin"},
     *   summary="Reorder question choices",
     *   @OA\Parameter(
     *     name="question",
     *     in="path",
     *     required=true,
     *     description="Question ID",
     *     @OA\Schema(type="integer")
     *   ),
     *   @OA\RequestBody(
     *     required=true,
     *     @OA\JsonContent(
     *       oneOf={
     *         @OA\Schema(
     *           required={"order"},
     *           @OA\Property(property="order", type="array", @OA\Items(type="integer"))
     *         ),
     *         @OA\Schema(
     *           required={"items"},
     *           @OA\Property(
     *             property="items",
     *             type="array",
     *             @OA\Items(
     *               required={"id","position"},
     *               @OA\Property(property="id", type="integer"),
     *               @OA\Property(property="position", type="integer")
     *             )
     *           )
     *         )
     *       }
     *     )
     *   ),
     *   @OA\Response(response=204, description="Reordered successfully")
     * )
     */
    public function reorder(ReorderChoicesRequest $request, Question $question): JsonResponse
    {
        $payload = $request->validated();

        // Normalize input to [id => position]
        $positions = [];
        if (isset($payload['items'])) {
            foreach ($payload['items'] as $row) {
                $positions[(int)$row['id']] = (int)$row['position'];
            }
        } elseif (isset($payload['order'])) {
            foreach (array_values($payload['order']) as $index => $id) {
                $positions[(int)$id] = $index + 1;
            }
        } else {
            return response()->json(['message' => 'Invalid payload'], 422);
        }

        // Verify all IDs belong to this question
        $validCount = QuestionChoice::query()
            ->where('question_id', $question->id)
            ->whereIn('id', array_keys($positions))
            ->count();

        if ($validCount !== count($positions)) {
            return response()->json(['message' => 'Some choices do not belong to this question'], 422);
        }

        DB::transaction(function () use ($question, $positions): void {
            foreach ($positions as $id => $pos) {
                QuestionChoice::query()
                    ->where('question_id', $question->id)
                    ->where('id', $id)
                    ->update(['position' => $pos]);
            }
        });

        return response()->json([], 204);
    }
}
