<?php

namespace App\Models;

use App\Models\Concerns\NeedsApproval;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Question extends Model
{
    use NeedsApproval;

    public const TYPES = ['mcq' => 'MCQ', 'written' => 'Written'];

    public const DIFFICULTY = ['easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard'];

    public const LETTERS = ['A', 'B', 'C', 'D', 'E', 'F'];

    public const LETTERS_BN = ['ক', 'খ', 'গ', 'ঘ', 'ঙ', 'চ'];

    /** Practice tracks (exam the student is preparing for). */
    public const TRACKS = ['admission' => 'Nursing admission', 'nursing_exam' => 'Nursing exams and licensing', 'midwifery' => 'Midwifery', 'govt_job' => 'Government jobs'];

    /** Where the question came from; licensing practice items must not pose as verified past papers. */
    public const ORIGINS = ['previous' => 'Previous question', 'reconstructed' => 'Reconstructed question', 'model' => 'Model question'];

    protected $guarded = ['id'];

    protected $casts = ['options' => 'array', 'is_active' => 'boolean', 'marks' => 'decimal:2', 'fact_date' => 'date', 'explanation_reviewed' => 'boolean', 'reviewed_at' => 'datetime'];

    /** Every student-facing question query filters on is_active, so a pending question stays inactive. */
    protected function approvalGatesActive(): bool
    {
        return true;
    }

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

    public function tags()
    {
        return $this->belongsToMany(QbTag::class, 'question_qb_tag');
    }

    /**
     * Comparable form of a question's text for duplicate detection: case,
     * spacing and punctuation are ignored, Bangla and English letters kept.
     */
    public static function normaliseText(?string $text): string
    {
        return preg_replace('/[^\p{L}\p{N}\p{M}]+/u', '', mb_strtolower(strip_tags((string) $text)));
    }

    /** Questions whose answers are not locked behind an unreleased paper. */
    public function scopeAnswerable($query)
    {
        return $query->where(fn ($w) => $w
            ->whereDoesntHave('papers', fn ($p) => $p->where('papers.is_active', true))
            ->orWhereHas('papers', fn ($p) => $p->where('papers.is_active', true)->where('papers.answers_released', true)));
    }

    /**
     * Of the given ids, those whose answers this visitor may see. With a paper, the paper's own
     * access and release rules apply; without one, a question that sits in active papers needs
     * at least one released paper the visitor can open.
     */
    public static function answerableIds(array $ids, ?User $user, ?Paper $paper = null): array
    {
        if (! $ids) {
            return [];
        }
        if ($paper) {
            if ($paper->accessError($user) || ! $paper->answersVisibleTo($user)) {
                return [];
            }

            return DB::table('paper_question')->where('paper_id', $paper->id)->whereIn('question_id', $ids)
                ->pluck('question_id')->map(fn ($id) => (int) $id)->all();
        }
        $ids = self::whereIn('id', $ids)->where('is_active', true)->pluck('id')->all();
        if ($user?->isStaff()) {
            return $ids;
        }
        $papers = Paper::listed()->join('paper_question', 'paper_question.paper_id', '=', 'papers.id')
            ->whereIn('paper_question.question_id', $ids)
            ->get(['papers.id', 'papers.access', 'papers.course_id', 'papers.answers_released', 'paper_question.question_id'])
            ->groupBy('question_id');

        return array_values(array_filter($ids, function ($id) use ($papers, $user) {
            $list = $papers->get($id);

            return ! $list || $list->contains(fn ($p) => $p->answers_released && ! $p->accessError($user));
        }));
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
