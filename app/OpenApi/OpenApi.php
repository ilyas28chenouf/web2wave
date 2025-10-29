<?php
declare(strict_types=1);

namespace App\OpenApi;

use OpenApi\Annotations as OA;

/**
 * @OA\Info(
 *   version="1.0.0",
 *   title="Web2Wave Quiz API",
 *   description="API for managing quizzes and running quiz sessions"
 * )
 *
 * @OA\Server(
 *   url="/",
 *   description="Base server"
 * )
 *
 * @OA\Tag(
 *   name="Admin",
 *   description="Admin CRUD endpoints"
 * )
 *
 * @OA\Tag(
 *   name="Run",
 *   description="Public quiz runner endpoints"
 * )
 *
 * @OA\Schema(
 *   schema="Quiz",
 *   type="object",
 *   required={"id","title","slug","is_active"},
 *   @OA\Property(property="id", type="integer", format="int64"),
 *   @OA\Property(property="title", type="string"),
 *   @OA\Property(property="slug", type="string"),
 *   @OA\Property(property="description", type="string", nullable=true),
 *   @OA\Property(property="is_active", type="boolean"),
 *   @OA\Property(property="sections", type="array", @OA\Items(ref="#/components/schemas/Section"))
 * )
 *
 * @OA\Schema(
 *   schema="Section",
 *   type="object",
 *   required={"id","quiz_id","title","position"},
 *   @OA\Property(property="id", type="integer", format="int64"),
 *   @OA\Property(property="quiz_id", type="integer", format="int64"),
 *   @OA\Property(property="title", type="string"),
 *   @OA\Property(property="description", type="string", nullable=true),
 *   @OA\Property(property="position", type="integer"),
 *   @OA\Property(property="questions", type="array", @OA\Items(ref="#/components/schemas/Question"))
 * )
 *
 * @OA\Schema(
 *   schema="Question",
 *   type="object",
 *   required={"id","section_id","title","type","position"},
 *   @OA\Property(property="id", type="integer", format="int64"),
 *   @OA\Property(property="section_id", type="integer", format="int64"),
 *   @OA\Property(property="title", type="string"),
 *   @OA\Property(property="type", type="string", enum={"info","input","single_choice","multi_choice"}),
 *   @OA\Property(property="description", type="string", nullable=true),
 *   @OA\Property(property="image_url", type="string", nullable=true),
 *   @OA\Property(property="icon", type="string", nullable=true),
 *   @OA\Property(property="button_label", type="string", nullable=true),
 *   @OA\Property(property="auto_advance", type="boolean"),
 *   @OA\Property(property="is_required", type="boolean"),
 *   @OA\Property(property="skippable", type="boolean"),
 *   @OA\Property(property="back_enabled", type="boolean"),
 *   @OA\Property(property="position", type="integer"),
 *   @OA\Property(property="question_choices", type="array", @OA\Items(ref="#/components/schemas/Choice"))
 * )
 *
 * @OA\Schema(
 *   schema="Choice",
 *   type="object",
 *   required={"id","question_id","label","value","position"},
 *   @OA\Property(property="id", type="integer", format="int64"),
 *   @OA\Property(property="question_id", type="integer", format="int64"),
 *   @OA\Property(property="label", type="string"),
 *   @OA\Property(property="value", type="string"),
 *   @OA\Property(property="description", type="string", nullable=true),
 *   @OA\Property(property="image_url", type="string", nullable=true),
 *   @OA\Property(property="icon", type="string", nullable=true),
 *   @OA\Property(property="position", type="integer")
 * )
 *
 * @OA\Schema(
 *   schema="Submission",
 *   type="object",
 *   required={"id","quiz_id","session_id","current_index"},
 *   @OA\Property(property="id", type="integer", format="int64"),
 *   @OA\Property(property="quiz_id", type="integer", format="int64"),
 *   @OA\Property(property="session_id", type="string", format="uuid"),
 *   @OA\Property(property="current_index", type="integer"),
 *   @OA\Property(property="finished_at", type="string", format="date-time", nullable=true)
 * )
 *
 * @OA\Schema(
 *   schema="Answer",
 *   type="object",
 *   required={"id","submission_id","question_id"},
 *   @OA\Property(property="id", type="integer", format="int64"),
 *   @OA\Property(property="submission_id", type="integer", format="int64"),
 *   @OA\Property(property="question_id", type="integer", format="int64"),
 *   @OA\Property(property="value_text", type="string", nullable=true),
 *   @OA\Property(property="value_json", type="object", nullable=true),
 *   @OA\Property(property="is_skipped", type="boolean")
 * )
 *
 * @OA\Schema(
 *   schema="StepResponse",
 *   type="object",
 *   required={"data","meta","ui"},
 *   @OA\Property(
 *     property="data",
 *     type="object",
 *     required={"section_title","question"},
 *     @OA\Property(property="section_title", type="string"),
 *     @OA\Property(
 *       property="question",
 *       type="object",
 *       @OA\Property(property="id", type="integer", format="int64"),
 *       @OA\Property(property="title", type="string"),
 *       @OA\Property(property="type", type="string", enum={"info","input","single_choice","multi_choice"}),
 *       @OA\Property(property="description", type="string", nullable=true),
 *       @OA\Property(property="image_url", type="string", nullable=true),
 *       @OA\Property(property="icon", type="string", nullable=true),
 *       @OA\Property(property="button_label", type="string", nullable=true)
 *     ),
 *     @OA\Property(property="choices", type="array", @OA\Items(ref="#/components/schemas/Choice"))
 *   ),
 *   @OA\Property(
 *     property="meta",
 *     type="object",
 *     required={"total","index","progress"},
 *     @OA\Property(property="total", type="integer"),
 *     @OA\Property(property="index", type="integer"),
 *     @OA\Property(property="progress", type="integer")
 *   ),
 *   @OA\Property(
 *     property="ui",
 *     type="object",
 *     required={"auto_advance","skippable","back_enabled"},
 *     @OA\Property(property="auto_advance", type="boolean"),
 *     @OA\Property(property="skippable", type="boolean"),
 *     @OA\Property(property="back_enabled", type="boolean"),
 *     @OA\Property(property="button_label", type="string", nullable=true)
 *   )
 * )
 *
 * @OA\Schema(
 *   schema="BeginResponse",
 *   type="object",
 *   required={"data"},
 *   @OA\Property(
 *     property="data",
 *     type="object",
 *     required={"submission_id","total_steps","current_index","session_id"},
 *     @OA\Property(property="submission_id", type="integer", format="int64"),
 *     @OA\Property(property="total_steps", type="integer"),
 *     @OA\Property(property="current_index", type="integer"),
 *     @OA\Property(property="session_id", type="string", format="uuid")
 *   )
 * )
 */
class OpenApi {}
