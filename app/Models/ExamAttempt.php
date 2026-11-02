<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ExamAttempt extends Model
{
    public const STATUSES = ['in_progress' => 'In progress', 'submitted' => 'Awaiting marking', 'marked' => 'Marked'];

    protected $guarded = ['id'];

    protected $hidden = ['token'];

    protected static function booted(): void
    {
        // Scholarship tests award their fee waiver the moment an attempt is fully marked.
        static::saved(function (ExamAttempt $attempt) {
            if ($attempt->status === 'marked' && $attempt->user_id && $attempt->wasChanged('status')) {
                \App\Services\Scholarship::awardFor($attempt);
            }
        });
    }

    protected $casts = [
        'question_order' => 'array', 'option_orders' => 'array', 'started_at' => 'datetime', 'deadline_at' => 'datetime',
        'submitted_at' => 'datetime', 'passed' => 'boolean',
        'gross_marks' => 'decimal:2', 'negative_marks' => 'decimal:2', 'written_marks' => 'decimal:2',
        'final_marks' => 'decimal:2', 'total_marks' => 'decimal:2', 'percentage' => 'decimal:2',
    ];

    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function answers()
    {
        return $this->hasMany(AttemptAnswer::class);
    }

    public function candidateName(): string
    {
        return $this->user?->name ?? $this->guest_name ?? 'Guest';
    }

    public function candidatePhone(): ?string
    {
        return $this->user?->phone ?? $this->guest_phone;
    }

    public function secondsLeft(): int
    {
        return $this->deadline_at ? max(0, now()->diffInSeconds($this->deadline_at, false)) : 0;
    }

    public function isOpen(): bool
    {
        return $this->status === 'in_progress' && $this->secondsLeft() > 0;
    }

    public function resultVisible(): bool
    {
        return $this->status === 'marked' && $this->exam->resultsReleased();
    }

    public function durationLabel(): string
    {
        $s = (int) $this->duration_seconds;
        return __(':m min :s sec', ['m' => num(intdiv($s, 60)), 's' => num(str_pad((string) ($s % 60), 2, '0', STR_PAD_LEFT))]);
    }

    public function scopeForStaff(Builder $q, User $user): Builder
    {
        return $user->isScopedInstructor() ? $q->whereHas('exam', fn ($e) => $e->forStaff($user)) : $q;
    }

    /**
     * Mark MCQ answers and total everything. Written answers keep the marks a
     * marker gave them; the attempt becomes "marked" once every written answer
     * has marks.
     */
    public function score(): void
    {
        $exam = $this->exam()->with('questions')->first();
        $answers = $this->answers()->get()->keyBy('question_id');
        $neg = (float) $exam->negative_mark;

        $correct = $wrong = $unanswered = $attempted = 0;
        $gross = $written = $total = $negative = 0.0;
        $pendingWritten = false;

        foreach ($exam->questions as $q) {
            $marks = (float) ($q->pivot->marks ?? $q->marks);
            $total += $marks;
            $a = $answers->get($q->id);

            if ($q->type === 'mcq') {
                if (! $a || $a->selected_option === null) {
                    $unanswered++;
                    $a?->forceFill(['is_correct' => null, 'marks_awarded' => 0])->save();
                    continue;
                }
                $attempted++;
                $isCorrect = (int) $a->selected_option === (int) $q->correct_option;
                $isCorrect ? $correct++ : $wrong++;
                $gross += $isCorrect ? $marks : 0;
                $pen = $q->penalty !== null ? (float) $q->penalty : $neg;
                if (! $isCorrect) {
                    $negative += $pen;
                }
                $a->forceFill(['is_correct' => $isCorrect, 'marks_awarded' => $isCorrect ? $marks : -$pen])->save();
            } else {
                if (! $a || (trim((string) $a->answer_text) === '' && ! $a->answer_file)) {
                    $unanswered++;
                    $a?->forceFill(['marks_awarded' => 0])->save();
                    continue;
                }
                $attempted++;
                if ($a->marks_awarded === null) {
                    $pendingWritten = true;
                } else {
                    $written += min($marks, (float) $a->marks_awarded);
                }
            }
        }

        $negative = round($negative, 2);
        $final = round(max(0, $gross - $negative + $written), 2);

        $this->fill([
            'attempted' => $attempted, 'correct' => $correct, 'wrong' => $wrong, 'unanswered' => $unanswered,
            'gross_marks' => $gross, 'negative_marks' => $negative, 'written_marks' => $written,
            'final_marks' => $final, 'total_marks' => $total,
            'percentage' => $total > 0 ? round($final / $total * 100, 2) : 0,
            'passed' => $exam->pass_mark !== null ? $final >= (float) $exam->pass_mark : null,
            'status' => $pendingWritten ? 'submitted' : 'marked',
        ])->save();
    }
}
