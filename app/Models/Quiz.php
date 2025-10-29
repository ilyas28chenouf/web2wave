<?php
declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Quiz extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function sections(): HasMany
    {
        return $this->hasMany(Section::class)->orderBy('position');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }

    public function orderedQuestions(): Collection
    {
        $sections = $this->sections()
            ->with(['questions' => function ($query) {
                $query->orderBy('position');
            }])
            ->orderBy('position')
            ->get();

        return $sections->flatMap(function (Section $section) {
            return $section->questions->map(function (Question $question) use ($section) {
                $question->setRelation('section', $section);
                return $question;
            });
        })->values();
    }

    public function totalSteps(): int
    {
        return $this->orderedQuestions()->count();
    }
}


