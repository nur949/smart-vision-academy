<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    public const TYPES = ['mcq' => 'MCQ', 'written' => 'Written'];

    public const DIFFICULTY = ['easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard'];

    public const LETTERS = ['A', 'B', 'C', 'D', 'E', 'F'];

    public const LETTERS_BN = ['ক', 'খ', 'গ', 'ঘ', 'ঙ', 'চ'];

    /** Practice tracks (exam the student is preparing for). */
    public const TRACKS = ['admission' => 'Nursing admission', 'nursing_exam' => 'Nursing exams and licensing', 'midwifery' => 'Midwifery', 'govt_job' => 'Government jobs'];

    /** Where the question came from; licensing practice items must not pose as verified past papers. */
    public const ORIGINS = ['previous' => 'Previous question', 'reconstructed' => 'Reconstructed question', 'model' => 'Model question'];

    protected $guarded = ['id'];

    protected $casts = ['options' => 'array', 'is_active' => 'boolean', 'marks' => 'decimal:2', 'fact_date' => 'date', 'explanation_reviewed' => 'boolean'];

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function exams()
    {
        return $this->belongsToMany(Exam::class)->withPivot('marks', 'sort_order');
    }

    /** Every paper this question appeared in (one record, many sources). */
    public function papers()
    {
        return $this->belongsToMany(Paper::class)->withPivot('number', 'section', 'marks');
    }

    public function reports()
    {
        return $this->hasMany(QuestionReport::class);
    }

    public function originLabel(): string
    {
        return self::ORIGINS[$this->origin] ?? 'Model question';
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isMcq(): bool
    {
        return $this->type === 'mcq';
    }

    public function correctLetter(): ?string
    {
        return $this->correct_option !== null ? (self::LETTERS[$this->correct_option] ?? null) : null;
    }

    public function getCorrectLetterAttribute(): ?string
    {
        return $this->correctLetter();
    }

    /** Options and the correct answer come from the custom question form. */
    public function afterAdminSave($request): void
    {
        if ($this->type !== 'mcq') {
            $this->forceFill(['options' => null, 'correct_option' => null])->save();
            return;
        }
        $raw = array_map(fn ($o) => clean_dashes(trim((string) $o)), (array) $request->input('options', []));
        $correct = (int) $request->input('correct_option');
        // Drop empty options while keeping the chosen answer pointing at the same text.
        $answerText = $raw[$correct] ?? null;
        $options = array_values(array_filter($raw, 'strlen'));
        $this->forceFill(['options' => $options, 'correct_option' => (int) array_search($answerText, $options, true)])->save();
    }

    public static function adminRules($request): array
    {
        if ($request->input('type') !== 'mcq') {
            return [];
        }
        $filled = array_filter((array) $request->input('options', []), fn ($o) => trim((string) $o) !== '');
        return [
            'options' => [function ($attr, $v, $fail) use ($filled) {
                if (count($filled) < 2) {
                    $fail('An MCQ needs at least two options.');
                }
            }],
            'correct_option' => ['required', 'integer', function ($attr, $v, $fail) use ($filled) {
                if (! array_key_exists((int) $v, $filled)) {
                    $fail('The correct answer must be one of the filled options.');
                }
            }],
        ];
    }
}
