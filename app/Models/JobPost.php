<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** A vacancy listed in Jobs & Recruitment. Named JobPost because "jobs" is Laravel's queue table. */
class JobPost extends Model
{
    protected $guarded = ['id'];

    public const CATEGORIES = [
        'government' => 'Government',
        'autonomous' => 'Autonomous',
        'ngo_private' => 'NGO / Private',
        'international' => 'International',
    ];

    public const TYPES = [
        'full_time' => 'Full time',
        'part_time' => 'Part time',
        'contract' => 'Contract',
        'project' => 'Project based',
        'internship' => 'Internship',
        'volunteer' => 'Volunteer',
    ];

    public const APPLY_METHODS = [
        'online' => 'Online, on the employer website',
        'email' => 'By email',
        'postal' => 'By post or by hand',
        'in_person' => 'Walk-in interview',
        'own' => 'Apply here (Smart Vision Academy vacancy)',
    ];

    public const STATUSES = ['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived'];

    protected $casts = [
        'tags' => 'array', 'related_course_codes' => 'array',
        'deadline_date' => 'date', 'deadline_extended_from' => 'date', 'published_on' => 'date', 'last_checked_on' => 'date',
        'experience_years' => 'decimal:1', 'is_own' => 'boolean', 'is_featured' => 'boolean', 'attachment_authorised' => 'boolean',
    ];

    public function saves()
    {
        return $this->hasMany(JobSave::class);
    }

    public function applications()
    {
        return $this->hasMany(JobApplication::class);
    }

    public function reports()
    {
        return $this->hasMany(JobReport::class);
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('status', 'published');
    }

    /** Published and not past its deadline (a listing without a deadline stays open until archived). */
    public function scopeOpen(Builder $q): Builder
    {
        return $q->published()->where(fn ($w) => $w->whereNull('deadline_date')->orWhere('deadline_date', '>=', now('Asia/Dhaka')->subDay()->toDateString()));
    }

    public function label(): string
    {
        return is_bn() && $this->title_bn ? $this->title_bn : $this->title;
    }

    public function url(): string
    {
        return route('jobs.show', $this->slug);
    }

    public function categoryLabel(): string
    {
        return __(self::CATEGORIES[$this->category] ?? $this->category);
    }

    public function typeLabel(): string
    {
        return __(self::TYPES[$this->employment_type] ?? $this->employment_type);
    }

    /**
     * Closing moment in the source's own timezone. When only a date was published
     * the listing stays open to the end of that day (see hasExactClosingTime()).
     */
    public function closesAt(): ?CarbonImmutable
    {
        if (! $this->deadline_date) {
            return null;
        }
        $tz = $this->deadline_timezone ?: 'Asia/Dhaka';
        $day = CarbonImmutable::parse($this->deadline_date->toDateString(), $tz);

        return $this->deadline_time ? $day->setTimeFromTimeString($this->deadline_time) : $day->endOfDay();
    }

    public function hasExactClosingTime(): bool
    {
        return (bool) $this->deadline_time;
    }

    public function isOpen(): bool
    {
        return $this->status === 'published' && (! $this->closesAt() || $this->closesAt()->isFuture());
    }

    public function daysLeft(): ?int
    {
        $closes = $this->closesAt();

        return $closes && $closes->isFuture() ? (int) floor(now()->diffInDays($closes, true)) : null;
    }

    /** Deadline as shown to readers, in the source timezone, with the time only when the source gave one. */
    public function deadlineText(): ?string
    {
        if (! $this->deadline_date) {
            return null;
        }
        $text = local_date($this->deadline_date, 'd M Y');
        if ($this->deadline_time) {
            $time = CarbonImmutable::parse($this->deadline_date->toDateString().' '.$this->deadline_time, $this->deadline_timezone);
            $text .= ', '.(is_bn() ? bn_digits($time->format('h:i A')) : $time->format('h:i A'));
            if ($this->deadline_timezone !== 'Asia/Dhaka') {
                $text .= ' ('.$this->deadline_timezone.')';
            }
        }

        return $text;
    }

    public function salaryVisible(): bool
    {
        return filled($this->salary_text);
    }
}
