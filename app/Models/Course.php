<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    use HasActive;

    protected $guarded = ['id'];

    public const LEVELS = ['beginner' => 'Beginner', 'intermediate' => 'Intermediate', 'advanced' => 'Advanced'];

    // Filter buckets for the course list, in months: [label, min, max].
    public const DURATIONS = [
        'short' => ['Up to 1 month', 0, 1],
        'medium' => ['1 to 3 months', 1.01, 3],
        'long' => ['3 to 6 months', 3.01, 6],
        'year' => ['More than 6 months', 6.01, 99],
    ];

    protected $casts = [
        'is_active' => 'boolean', 'is_featured' => 'boolean', 'needs_bnmc' => 'boolean', 'duration_months' => 'decimal:1',
        'benefits' => 'array', 'faqs' => 'array', 'features' => 'array', 'outcomes' => 'array', 'deadline' => 'date',
        'fee' => 'decimal:2', 'discount_fee' => 'decimal:2',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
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

    public function instructor()
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function batches()
    {
        return $this->hasMany(Batch::class)->orderByDesc('start_date');
    }

    public function openBatches()
    {
        return $this->hasMany(Batch::class)->where('is_active', true)->where('is_open', true)->orderBy('start_date');
    }

    public function modules()
    {
        return $this->hasMany(Module::class)->ordered();
    }

    public function reviews()
    {
        return $this->hasMany(CourseReview::class)->where('is_approved', true)->latest();
    }

    public function bundledBook()
    {
        return $this->belongsTo(Book::class, 'bundled_book_id');
    }

    /** Approved students, shown as the enrolled count on the course page. */
    public function enrolledCount(): int
    {
        return $this->enrollments()->whereIn('status', ['approved', 'completed'])->count();
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    public function exams()
    {
        return $this->hasMany(Exam::class);
    }

    public function books()
    {
        return $this->hasMany(Book::class);
    }

    /** Price the student pays after any discount. */
    public function price(): float
    {
        return (float) ($this->discount_fee !== null && $this->discount_fee < $this->fee ? $this->discount_fee : $this->fee);
    }

    public function hasDiscount(): bool
    {
        return $this->discount_fee !== null && (float) $this->discount_fee < (float) $this->fee;
    }

    public function isFree(): bool
    {
        return $this->price() <= 0;
    }

    public function seatsTaken(): int
    {
        return $this->enrollments()->whereIn('status', ['pending', 'approved', 'completed'])->count();
    }

    public function seatsLeft(): ?int
    {
        return $this->seats ? max(0, $this->seats - $this->seatsTaken()) : null;
    }

    public function isOpen(): bool
    {
        return $this->is_active && (! $this->deadline || $this->deadline->endOfDay()->isFuture())
            && ($this->seatsLeft() === null || $this->seatsLeft() > 0);
    }

    /** Title in the visitor's language: the Bangla title when one is set. */
    public function label(): string
    {
        return is_bn() && $this->title_bn ? $this->title_bn : $this->title;
    }

    public function summary(): ?string
    {
        return is_bn() && $this->excerpt_bn ? $this->excerpt_bn : $this->excerpt;
    }

    public function levelLabel(): ?string
    {
        return $this->level ? __(self::LEVELS[$this->level] ?? $this->level) : null;
    }

    public function mergedInto()
    {
        return $this->belongsTo(self::class, 'merged_into_id');
    }

    public function url(): string
    {
        return route('courses.show', $this->slug);
    }

    /** Instructors only manage their own courses in the admin panel. */
    public function scopeForStaff(Builder $q, User $user): Builder
    {
        return $user->isScopedInstructor() ? $q->where('instructor_id', $user->id) : $q;
    }

    public function lessonCount(): int
    {
        return Lesson::whereIn('module_id', $this->modules()->pluck('id'))->where('is_active', true)->count();
    }

    /** Photo behind the course page header: own photo, else one per category. */
    public function heroImage(): ?string
    {
        if ($this->hero_image) {
            return media($this->hero_image);
        }
        $map = [
            'nursing-admission-free' => 'course-diploma', 'nursing-admission-full' => 'og', 'nursing-exam-prep' => 'course-bnmc',
            'midwifery-prep' => 'course-osce', 'senior-staff-nurse' => 'course-gov', 'medtech-pharmacist' => 'training-research',
            'sacmo-health-assistant' => 'course-mph', 'govt-job-prep' => 'career-pathway',
        ];
        $file = 'uploads/seed/pexels/'.($map[$this->category?->slug] ?? 'course-bnmc').'.jpg';
        return is_file(public_path($file)) ? asset($file) : null;
    }
}
