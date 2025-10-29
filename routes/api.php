<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\PingController;
use App\Http\Controllers\Api\QuizzesController;
use App\Http\Controllers\Api\SectionsController;
use App\Http\Controllers\Api\QuestionsController;
use App\Http\Controllers\Api\QuestionChoicesController;
use App\Http\Controllers\Api\RunnerController;
use App\Http\Controllers\Api\Admin\SubmissionsController as AdminSubmissionsController;

Route::get('/ping', PingController::class);

// Admin CRUD (no auth for now)
Route::apiResource('quizzes', QuizzesController::class)->only(['index', 'store', 'show', 'update', 'destroy']);

Route::post('quizzes/{quiz}/sections', [SectionsController::class, 'store']);
Route::put('sections/{section}', [SectionsController::class, 'update']);
Route::delete('sections/{section}', [SectionsController::class, 'destroy']);
Route::post('quizzes/{quiz}/sections/reorder', [SectionsController::class, 'reorder']);

Route::post('sections/{section}/questions', [QuestionsController::class, 'store']);
Route::put('questions/{question}', [QuestionsController::class, 'update']);
Route::delete('questions/{question}', [QuestionsController::class, 'destroy']);

Route::post('questions/{question}/choices', [QuestionChoicesController::class, 'store']);
Route::put('choices/{choice}', [QuestionChoicesController::class, 'update']);
Route::delete('choices/{choice}', [QuestionChoicesController::class, 'destroy']);
Route::post('questions/{question}/choices/reorder', [QuestionChoicesController::class, 'reorder']);

// Runner (public)
Route::post('quizzes/{slug}/begin', [RunnerController::class, 'begin']);
Route::get('quizzes/{slug}/step/{index}', [RunnerController::class, 'getStep'])->whereNumber('index');
Route::post('quizzes/{slug}/step/{index}', [RunnerController::class, 'submitStep'])->whereNumber('index');
Route::post('quizzes/{slug}/back', [RunnerController::class, 'back']);
Route::post('quizzes/{slug}/finish', [RunnerController::class, 'finish']);

// Admin submissions (read-only)
Route::prefix('admin')->group(function () {
    Route::get('quizzes/{slug}/submissions', [AdminSubmissionsController::class, 'indexByQuiz']);
    Route::get('submissions/{id}', [AdminSubmissionsController::class, 'show']);
});
