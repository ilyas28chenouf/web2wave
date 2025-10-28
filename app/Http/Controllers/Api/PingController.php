<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use OpenApi\Annotations as OA;

class PingController extends Controller
{
    /**
     * @OA\Get(
     *   path="/api/ping",
     *   tags={"Test"},
     *   summary="Health check",
     *   @OA\Response(
     *     response=200,
     *     description="OK",
     *     @OA\JsonContent(@OA\Property(property="pong", type="boolean", example=true))
     *   )
     * )
     */
    public function __invoke(): JsonResponse {
        return response()->json(['pong' => true]);
    }
}
