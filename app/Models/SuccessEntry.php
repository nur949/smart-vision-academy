<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use App\Models\Concerns\HasDisplayName;
use Illuminate\Database\Eloquent\Model;

class SuccessEntry extends Model
{
    use HasActive, HasDisplayName;

    public const EXAMS = [
        'bnmc' => 'BNMC licensing exam',
        'bsc_admission' => 'B.Sc Nursing admission',
        'diploma_admission' => 'Diploma Nursing admission',
        'midwifery_admission' => 'Midwifery admission',
        'ssn' => 'Senior Staff Nurse recruitment',
        'midwife_recruitment' => 'Midwife recruitment',
        'other_job' => 'Other health job',
        'abroad' => 'Abroad licensing',
    ];

    public const FIRST_YEAR = 2023;

    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'consent_at' => 'datetime',
        'merit_position' => 'integer',
        'year' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => cache()->forget('stories.timeline'));
        static::deleted(fn () => cache()->forget('stories.timeline'));
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function examLabel(): string
    {
        return self::EXAMS[$this->exam] ?? (string) $this->exam;
    }

    public static function years(): array
    {
        return range((int) now()->format('Y'), self::FIRST_YEAR);
    }
}
