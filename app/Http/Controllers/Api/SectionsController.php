<?php
declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Sections\ReorderSectionsRequest;
use App\Http\Requests\Api\Sections\StoreSectionRequest;
use App\Http\Requests\Api\Sections\UpdateSectionRequest;
use App\Models\Quiz;
use App\Models\Section;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use OpenApi\Annotations as OA;

/**
 * @OA\Tag(
 *   name="Admin",
 *   description="Admin endpoints for managing quiz sections (blocks)"
 * )
 */
class SectionsController extends Controller
{
    /**
     * Create a section for a quiz
     *
     * @OA\Post(
     *   path="/api/admin/quizzes/{quiz}/sections",
     *   tags={"Admin"},
     *   summary="Create section",
     *   @OA\Parameter(
     *     name="quiz", in="path", required=true, @OA\Schema(type="integer")
     *   ),
     *   @OA\RequestBody(
     *     required=true,
     *     @OA\JsonContent(
     *       required={"title"},
     *       @OA\Property(property="title", type="string", example="Basics"),
     *       @OA\Property(property="description", type="string", nullable=true),
     *       @OA\Property(property="position", type="integer", nullable=true, example=1)
     *     )
     *   ),
     *   @OA\Response(
     *     response=201, description="Created",
     *     @OA\JsonContent(@OA\Property(property="data", ref="#/components/schemas/Section"))
     *   )
     * )
     */
    public function store(StoreSectionRequest $request, Quiz $quiz): JsonResponse
    {
        $data = $request->validated();
        $data['quiz_id'] = $quiz->id;

        // Auto position if not provided
        if (!array_key_exists('position', $data) || $data['position'] === null) {
            $data['position'] = (int) Section::query()
                ->where('quiz_id', $quiz->id)
                ->max('position') + 1;
        }

        $section = Section::query()->create($data);

        return response()->json(['data' => $section], 201);
    }

    /**
     * Update a section
     *
     * @OA\Patch(
     *   path="/api/admin/sections/{section}",
     *   tags={"Admin"},
     *   summary="Update section",
     *   @OA\Parameter(
     *     name="section", in="path", required=true, @OA\Schema(type="integer")
     *   ),
     *   @OA\RequestBody(
     *     @OA\JsonContent(
     *       @OA\Property(property="title", type="string", example="Basics (v2)"),
     *       @OA\Property(property="description", type="string", nullable=true),
     *       @OA\Property(property="position", type="integer", nullable=true, example=2)
     *     )
     *   ),
     *   @OA\Response(
     *     response=200, description="OK",
     *     @OA\JsonContent(@OA\Property(property="data", ref="#/components/schemas/Section"))
     *   )
     * )
     */
    public function update(UpdateSectionRequest $request, Section $section): JsonResponse
    {
        $section->update($request->validated());

        return response()->json(['data' => $section]);
    }

    /**
     * Delete a section
     *
     * @OA\Delete(
     *   path="/api/admin/sections/{section}",
     *   tags={"Admin"},
     *   summary="Delete section",
     *   @OA\Parameter(
     *     name="section", in="path", required=true, @OA\Schema(type="integer")
     *   ),
     *   @OA\Response(response=204, description="Deleted")
     * )
     */
    public function destroy(Section $section): JsonResponse
    {
        $section->delete();

        return response()->json([], 204);
    }

    /**
     * Reorder sections of a quiz
     *
     * Accepts either:
     * - {"order":[3,1,2]}  // IDs in desired order (1-based positions assigned)
     * - {"items":[{"id":3,"position":1},{"id":1,"position":2}]}
     *
     * @OA\Post(
     *   path="/api/admin/quizzes/{quiz}/sections/reorder",
     *   tags={"Admin"},
     *   summary="Reorder sections",
     *   @OA\Parameter(
     *     name="quiz", in="path", required=true, @OA\Schema(type="integer")
     *   ),
     *   @OA\RequestBody(
     *     required=true,
     *     @OA\JsonContent(
     *       oneOf={
     *         @OA\Schema(
     *           required={"order"},
     *           @OA\Property(property="order", type="array", @OA\Items(type="integer"), example={3,1,2})
     *         ),
     *         @OA\Schema(
     *           required={"items"},
     *           @OA\Property(
     *             property="items", type="array",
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
     *   @OA\Response(response=204, description="Reordered")
     * )
     */
    public function reorder(ReorderSectionsRequest $request, Quiz $quiz): JsonResponse
    {
        $payload = $request->validated();

        // Normalize to [id => position]
        $positions = [];
        if (isset($payload['items'])) {
            foreach ($payload['items'] as $row) {
                $positions[(int) $row['id']] = (int) $row['position'];
            }
        } elseif (isset($payload['order'])) {
            foreach (array_values($payload['order']) as $idx => $id) {
                $positions[(int) $id] = $idx + 1;
            }
        } else {
            return response()->json(['message' => 'Invalid payload'], 422);
        }

        // Validate ownership: all IDs must belong to this quiz
        $ids = array_keys($positions);
        $validCount = Section::query()
            ->where('quiz_id', $quiz->id)
            ->whereIn('id', $ids)
            ->count();

        if ($validCount !== count($ids)) {
            return response()->json([
                'message' => 'Some sections do not belong to the specified quiz',
            ], 422);
        }

        DB::transaction(function () use ($quiz, $positions): void {
            foreach ($positions as $id => $pos) {
                Section::query()
                    ->where('quiz_id', $quiz->id)
                    ->where('id', $id)
                    ->update(['position' => (int) $pos]);
            }
        });

        return response()->json([], 204);
    }
}
