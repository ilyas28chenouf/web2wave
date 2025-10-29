<?php
declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Question;
use App\Models\QuestionChoice;
use App\Models\Quiz;
use App\Models\Section;
use Illuminate\Database\Seeder;

class OnboardingQuizSeeder extends Seeder
{
    public function run(): void
    {
        $existing = Quiz::query()->where('slug', 'onboarding')->first();
        if ($existing) {
            $existing->delete();
        }

        $quiz = Quiz::query()->create([
            'title' => 'Onboarding',
            'slug' => 'onboarding',
            'description' => null,
            'is_active' => true,
        ]);

        $sectionBasics = Section::query()->create([
            'quiz_id' => $quiz->id,
            'title' => 'Basics',
            'description' => null,
            'position' => 1,
        ]);

        $welcome = Question::query()->create([
            'section_id' => $sectionBasics->id,
            'title' => 'Welcome to Web2Wave!',
            'type' => 'info',
            'description' => null,
            'image_url' => null,
            'icon' => null,
            'button_label' => 'Start',
            'auto_advance' => false,
            'is_required' => false,
            'skippable' => true,
            'back_enabled' => true,
            'position' => 1,
        ]);

        $platform = Question::query()->create([
            'section_id' => $sectionBasics->id,
            'title' => 'Platform?',
            'type' => 'single_choice',
            'description' => null,
            'image_url' => null,
            'icon' => null,
            'button_label' => null,
            'auto_advance' => true,
            'is_required' => true,
            'skippable' => false,
            'back_enabled' => true,
            'position' => 2,
        ]);

        $choicesPlatform = [
            ['label' => 'iOS', 'value' => 'ios'],
            ['label' => 'Android', 'value' => 'android'],
            ['label' => 'Both', 'value' => 'both'],
        ];
        foreach ($choicesPlatform as $index => $choice) {
            QuestionChoice::query()->create([
                'question_id' => $platform->id,
                'label' => $choice['label'],
                'value' => $choice['value'],
                'description' => null,
                'image_url' => null,
                'icon' => null,
                'position' => $index + 1,
            ]);
        }

        $interests = Question::query()->create([
            'section_id' => $sectionBasics->id,
            'title' => 'Interests?',
            'type' => 'multi_choice',
            'description' => null,
            'image_url' => null,
            'icon' => null,
            'button_label' => null,
            'auto_advance' => false,
            'is_required' => false,
            'skippable' => true,
            'back_enabled' => true,
            'position' => 3,
        ]);

        $choicesInterests = [
            ['label' => 'Paywalls', 'value' => 'paywalls'],
            ['label' => 'Onboarding', 'value' => 'onboarding'],
            ['label' => 'Push', 'value' => 'push'],
        ];
        foreach ($choicesInterests as $index => $choice) {
            QuestionChoice::query()->create([
                'question_id' => $interests->id,
                'label' => $choice['label'],
                'value' => $choice['value'],
                'description' => null,
                'image_url' => null,
                'icon' => null,
                'position' => $index + 1,
            ]);
        }

        $sectionContact = Section::query()->create([
            'quiz_id' => $quiz->id,
            'title' => 'Contact',
            'description' => null,
            'position' => 2,
        ]);

        $email = Question::query()->create([
            'section_id' => $sectionContact->id,
            'title' => 'Your email?',
            'type' => 'input',
            'description' => null,
            'image_url' => null,
            'icon' => null,
            'button_label' => 'Finish',
            'auto_advance' => false,
            'is_required' => true,
            'skippable' => false,
            'back_enabled' => true,
            'position' => 1,
        ]);

        if ($this->command) {
            $this->command->info('Created Quiz: ID='.$quiz->id.' slug='.$quiz->slug);
            $this->command->info('Sections:');
            $this->command->info('  Basics ID='.$sectionBasics->id.' position='.$sectionBasics->position);
            $this->command->info('  Contact ID='.$sectionContact->id.' position='.$sectionContact->position);
            $this->command->info('Questions (Basics):');
            $this->command->info('  [1] Welcome ID='.$welcome->id);
            $this->command->info('  [2] Platform? ID='.$platform->id);
            $this->command->info('    Choices: '.QuestionChoice::query()->where('question_id', $platform->id)->pluck('id')->implode(', '));
            $this->command->info('  [3] Interests? ID='.$interests->id);
            $this->command->info('    Choices: '.QuestionChoice::query()->where('question_id', $interests->id)->pluck('id')->implode(', '));
            $this->command->info('Questions (Contact):');
            $this->command->info('  [1] Your email? ID='.$email->id);
        }
    }
}


