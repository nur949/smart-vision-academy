<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** A real (or clearly labelled reconstructed/model) exam paper in the Question Bank. */
class Paper extends Model
{
    use HasActive;

    public const TYPES = ['mcq' => 'MCQ', 'written' => 'Written', 'mixed' => 'MCQ + Written'];

    public const STAGES = ['preliminary' => 'Preliminary', 'written' => 'Written', 'viva' => 'Viva', 'final' => 'Final'];

    public const ORIGINS = ['previous' => 'Previous question', 'reconstructed' => 'Reconstructed question', 'model' => 'Model question'];

    public const ACCESS = ['public' => 'Free', 'login' => 'Login required', 'course' => 'Course students only'];

    protected $guarded = ['id'];

    protected $casts = [
        'exam_date' => 'date', 'answers_released' => 'boolean', 'allow_download' => 'boolean',
        'is_featured' => 'boolean', 'is_active' => 'boolean', 'original_marks' => 'decimal:2',
    ];

    public function institution()
    {
        return $this->belongsTo(QbInstitution::class, 'qb_institution_id');
    }

    public function programme()
    {
        return $this->belongsTo(Programme::class);
    }

    public function year()
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    public function categories()
    {
        return $this->belongsToMany(QbCategory::class, 'paper_qb_category');
    }

    public function posts()
    {
        return $this->belongsToMany(QbPost::class, 'paper_qb_post');
    }

    /** Questions in their original order. */
    public function questions()
    {
        return $this->belongsToMany(Question::class)->withPivot('number', 'section', 'marks')->orderBy('paper_question.number')->orderBy('paper_question.question_id');
    }

    public function scopeListed(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function url(): string
    {
        return route('qb.paper', $this->slug);
    }

    public function label(): string
    {
        return is_bn() || ! $this->title_en ? $this->title : $this->title_en;
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->paper_type] ?? 'MCQ';
    }

    public function originLabel(): string
    {
        return self::ORIGINS[$this->origin] ?? 'Previous question';
    }

    public function hasSource(): bool
    {
        return (bool) $this->source_file;
    }

    public function canDownload(): bool
    {
        return $this->hasSource() && $this->allow_download;
    }

    /** Null when the visitor may open the paper, else 'login' or 'course'. */
    public function accessError(?User $user): ?string
    {
        if ($this->access === 'public') {
            return null;
        }
        if (! $user) {
            return 'login';
        }
        if ($user->isStaff() || $this->access === 'login') {
            return null;
        }
        if ($this->course_id && ! $user->hasCourseAccess($this->course_id)) {
            return 'course';
        }

        return null;
    }

    /** Question counts per section, for the paper header. */
    public function sectionCounts(): array
    {
        return DB::table('paper_question')->where('paper_id', $this->id)
            ->select('section', DB::raw('COUNT(*) as n'))->groupBy('section')->pluck('n', 'section')
            ->mapWithKeys(fn ($n, $s) => [$s ?: __('General') => $n])->all();
    }

    /**
     * The exam that runs this paper with its original time and marks, built on
     * first use. Attempts on it are comparable and ranked together.
     */
    public function examForRun(): ?Exam
    {
        $ids = $this->questions()->where('questions.type', 'mcq')->where('questions.is_active', true)->pluck('questions.id');
        if ($ids->isEmpty()) {
            return null;
        }
        $exam = $this->exam;
        if (! $exam) {
            $exam = Exam::create([
                'title' => $this->title,
                'slug' => 'paper-'.Str::limit($this->slug, 60, '').'-'.Str::lower(Str::random(5)),
                'type' => 'mcq', 'category' => 'paper', 'access' => $this->access === 'public' ? 'public' : 'login',
                'course_id' => $this->access === 'course' ? $this->course_id : null,
                'duration_minutes' => $this->original_minutes ?: max(10, (int) ceil($ids->count() * 0.6)),
                'negative_mark' => 0.25, 'max_attempts' => 3, 'show_explanation' => 'after_submit', 'result_mode' => 'instant',
                'collect_guest_info' => true, 'is_practice' => false, 'is_active' => true, 'is_featured' => false,
                'description' => $this->description,
                'instructions' => __('Original paper: :title. Questions are in their original order.', ['title' => $this->title]),
            ]);
            $this->forceFill(['exam_id' => $exam->id])->saveQuietly();
        }
        $attach = [];
        foreach ($ids->values() as $i => $id) {
            $attach[$id] = ['sort_order' => $i];
        }
        $exam->questions()->sync($attach);

        return $exam;
    }

    /** Keep the categories and posts pivots in step after an admin save. */
    public function afterAdminSave($request): void
    {
        if (! $this->slug) {
            $this->forceFill(['slug' => Str::slug($this->title_en ?: $this->title) ?: Str::lower(Str::random(10))])->saveQuietly();
        }
    }
}
