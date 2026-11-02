<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Exam extends Model
{
    public const TYPES = ['mcq' => 'MCQ', 'written' => 'Written', 'mixed' => 'MCQ + written'];

    /** What kind of assessment this is (separate from the MCQ/written format). */
    public const CATEGORIES = ['lecture_quiz' => 'Lecture quiz', 'subject_test' => 'Subject / chapter test', 'model_test' => 'Full model test', 'paper' => 'Past paper exam'];

    public const ACCESS = ['public' => 'Public / free test', 'login' => 'Any logged-in student', 'course' => 'Course / batch students only'];

    public const EXPLANATION = ['never' => 'Never', 'after_submit' => 'Right after submitting', 'after_result' => 'When the result is published'];

    public const RESULT_MODES = ['instant' => 'Instantly after submitting', 'manual' => 'When an admin publishes it'];

    /** Special runs of the exam system: the Friday free test and the pre-admission scholarship test. */
    public const KINDS = ['standard' => 'Standard', 'weekly' => 'Weekly free model test', 'scholarship' => 'Scholarship test'];

    public const TIERS = ['free' => 'Free', 'paid' => 'Paid (pack or subscription)'];

    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean', 'is_featured' => 'boolean', 'shuffle_questions' => 'boolean', 'shuffle_options' => 'boolean',
        'collect_guest_info' => 'boolean', 'allow_written_upload' => 'boolean', 'starts_at' => 'datetime', 'ends_at' => 'datetime',
        'result_published_at' => 'datetime', 'pass_mark' => 'decimal:2', 'negative_mark' => 'decimal:2', 'is_practice' => 'boolean',
    ];

    public function questions()
    {
        return $this->belongsToMany(Question::class)->withPivot('marks', 'sort_order')->orderBy('exam_question.sort_order')->orderBy('exam_question.id');
    }

    public function practiceSession()
    {
        return $this->hasOne(PracticeSession::class);
    }

    /** Practice mode: show the right answer and explanation as soon as an option is picked. */
    public function instantFeedback(): bool
    {
        return $this->is_practice && $this->practiceSession?->mode === 'practice';
    }

    public function attempts()
    {
        return $this->hasMany(ExamAttempt::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function batch()
    {
        return $this->belongsTo(Batch::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? 'Full model test';
    }

    public function totalMarks(): float
    {
        return (float) $this->questions->sum(fn ($q) => (float) ($q->pivot->marks ?? $q->marks));
    }

    public function hasWritten(): bool
    {
        return $this->questions->contains(fn ($q) => $q->type === 'written');
    }

    public function isPublic(): bool
    {
        return $this->access === 'public';
    }

    public function isRunning(): bool
    {
        return $this->is_active && (! $this->starts_at || $this->starts_at->isPast()) && (! $this->ends_at || $this->ends_at->isFuture());
    }

    public function statusLabel(): string
    {
        if (! $this->is_active) {
            return 'Inactive';
        }
        if ($this->starts_at && $this->starts_at->isFuture()) {
            return 'Upcoming';
        }
        if ($this->ends_at && $this->ends_at->isPast()) {
            return 'Ended';
        }

        return 'Live';
    }

    public function resultsReleased(): bool
    {
        return $this->result_mode === 'instant' || $this->result_published_at !== null;
    }

    /** Can this user (or a guest) take the exam? Returns an error message or null. */
    public function accessError(?User $user): ?string
    {
        if (! $this->is_active) {
            return __('This exam is not available.');
        }
        if ($this->starts_at && $this->starts_at->isFuture()) {
            return __('This exam starts on :time.', ['time' => dhaka_time($this->starts_at)]);
        }
        if ($this->ends_at && $this->ends_at->isPast()) {
            return __('This exam has ended.');
        }
        if (($this->access !== 'public' || $this->needsLogin()) && ! $user) {
            return 'login';
        }
        if ($this->is_practice && $this->created_by !== $user?->id) {
            return __('This practice set belongs to another student.');
        }
        if ($this->tier === 'paid' && ! $user->isStaff()) {
            return \App\Services\ExamAccess::allows($user, $this) ? null : __('This is a paid test. Get a test pack or the monthly subscription to take it.');
        }
        if ($this->access === 'course' && ! $user->isStaff() && ! $user->hasCourseAccess($this->course_id, $this->batch_id)) {
            return __('This exam is only for approved students of :course.', ['course' => $this->course?->title ?? __('the course')]);
        }

        return null;
    }

    public function scopeForStaff(Builder $q, User $user): Builder
    {
        return $user->isScopedInstructor()
            ? $q->where(fn ($w) => $w->where('created_by', $user->id)->orWhereHas('course', fn ($c) => $c->where('instructor_id', $user->id)))
            : $q;
    }

    /** Question count and total marks for test cards in one query (pivot marks override the question's own). */
    public function scopeWithCardTotals(Builder $q): Builder
    {
        return $q->withCount('questions')->withSum('questions as marks_total', DB::raw('COALESCE(exam_question.marks, questions.marks)'));
    }

    /** Free (public), Member (any login) or Premium (course access). */
    /** Weekly, scholarship and paid tests collect the student's account (lead capture). */
    public function needsLogin(): bool
    {
        return $this->tier === 'paid' || in_array($this->kind, ['weekly', 'scholarship'], true);
    }

    public function packs()
    {
        return $this->belongsToMany(ExamPack::class, 'exam_pack_exam');
    }

    public function accessTier(): string
    {
        if ($this->tier === 'paid') {
            return 'Premium';
        }

        return match ($this->access) {
            'public' => 'Free',
            'login' => 'Member',
            default => 'Premium',
        };
    }

    public function scopeListed(Builder $q): Builder
    {
        return $q->where('is_active', true)->where('is_practice', false)->where('category', '!=', 'paper')->where(fn ($w) => $w->whereNull('ends_at')->orWhere('ends_at', '>', now()->subDays(30)));
    }

    /**
     * Ranking: final marks, then fewer wrong answers, then shorter time.
     * Writes merit_position on every marked attempt (best attempt per candidate).
     */
    public function recalculateMerit(): void
    {
        if ($this->is_practice) {
            return;
        }
        // Fair tie rule: equal marks and wrongs ranked by shorter time; paper imports
        // without time data fall after the timed attempts, never ahead of them.
        $attempts = $this->attempts()->whereIn('status', ['submitted', 'marked'])
            ->orderByDesc('final_marks')->orderBy('wrong')->orderByRaw('duration_seconds IS NULL, duration_seconds asc')->orderBy('id')->get();

        $seen = [];
        $pos = 0;
        foreach ($attempts as $a) {
            $who = $a->user_id ? 'u'.$a->user_id : 'g'.($a->guest_phone ?: $a->id);
            if (isset($seen[$who])) {
                $a->merit_position = null;
            } else {
                $seen[$who] = true;
                $a->merit_position = ++$pos;
            }
            $a->saveQuietly();
        }
    }
}
