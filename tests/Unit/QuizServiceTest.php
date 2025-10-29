<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Services\QuizService;
use Tests\TestCase;

class QuizServiceTest extends TestCase
{
	public function test_load_quiz_with_structure(): void
	{
		$this->markTestIncomplete('Implement: verify quiz loads with sections, questions, and choices.');
	}

	public function test_flattened_questions_have_global_indices(): void
	{
		$this->markTestIncomplete('Implement: verify questions are flattened and indices are assigned.');
	}

	public function test_compute_progress_formula(): void
	{
		$service = new QuizService();
		self::assertSame(0, $service->computeProgress(1, 10));
		self::assertSame(10, $service->computeProgress(2, 10));
		self::assertSame(99, $service->computeProgress(10, 10));
		self::assertSame(0, $service->computeProgress(3, 0));
	}

	public function test_validate_and_store_answer_skipped(): void
	{
		$this->markTestIncomplete('Implement: verify skipped answers persist when skippable.');
	}

	public function test_validate_and_store_answer_choices(): void
	{
		$this->markTestIncomplete('Implement: verify choices must be valid and stored canonical.');
	}

	public function test_get_ui_hints(): void
	{
		$this->markTestIncomplete('Implement: verify UI hints reflect question fields.');
	}
}



