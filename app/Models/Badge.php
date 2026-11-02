<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Badge extends Model
{
    use HasActive;

    /** Rule type => what the threshold counts. */
    public const RULES = [
        'lessons_completed' => 'Lessons completed',
        'course_progress' => 'Best course progress (%)',
        'tests_passed' => 'Model tests passed',
        'streak_days' => 'Longest study streak (days)',
        'qb_answered' => 'Question bank MCQs answered',
        'leaderboard_top' => 'Weekly leaderboard rank (top N)',
    ];

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean', 'threshold' => 'integer'];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('engage:badges'));
        static::deleted(fn () => Cache::forget('engage:badges'));
    }

    public function label(): string
    {
        return is_bn() && $this->name_bn ? $this->name_bn : $this->name;
    }

    public function holders()
    {
        return $this->hasMany(UserBadge::class);
    }
}
