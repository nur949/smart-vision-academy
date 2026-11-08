<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use App\Services\QbAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;

/** An OSCE circuit: 4 to 8 stations run one after another. */
class OsceExam extends Model
{
    use HasActive;

    public const MIN_STATIONS = 4;

    public const MAX_STATIONS = 8;

    public const MODES = ['practice' => 'Practice (self or peer)', 'examined' => 'Examined (staff examiner marks)'];

    public const ACCESS = ['free' => 'Free for any logged-in student', 'course' => 'Approved students of the linked course', 'pro' => 'Smart Vision Pro'];

    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean',
        'reading_seconds' => 'integer',
        'pass_percent' => 'integer',
    ];

    public function stations(): BelongsToMany
    {
        return $this->belongsToMany(OsceChecklist::class, 'osce_exam_station')->withPivot('position')
            ->orderBy('osce_exam_station.position')->orderBy('osce_checklists.sort_order');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(OsceAttempt::class);
    }

    public function scopeForStaff(Builder $q, User $user): Builder
    {
        return $user->isScopedInstructor()
            ? $q->where(fn ($w) => $w->where('created_by', $user->id)->orWhereHas('course', fn ($c) => $c->where('instructor_id', $user->id)))
            : $q;
    }

    public function isPractice(): bool
    {
        return $this->mode !== 'examined';
    }

    public function readingSeconds(): int
    {
        $s = $this->reading_seconds ?? (int) setting('osce_reading_seconds', 60);

        return max(0, min(600, (int) $s));
    }

    /** Null when $user may sit this circuit as a candidate, else the reason (or "login"). */
    public function accessError(?User $user): ?string
    {
        if (! $this->is_active) {
            return __('This OSCE is not available.');
        }
        if (! $user) {
            return 'login';
        }
        if ($user->isStaff()) {
            return null;
        }
        if ($this->access === 'course' && ! $user->hasCourseAccess($this->course_id)) {
            return __('This OSCE is only for approved students of :course.', ['course' => $this->course?->title ?? __('the course')]);
        }
        if ($this->access === 'pro' && ! QbAccess::isPro($user)) {
            return __('This OSCE is part of Smart Vision Pro.');
        }

        return null;
    }

    public function url(): string
    {
        return route('osce.show', $this->slug);
    }

    public static function adminRules(Request $request): array
    {
        // Both inputs already carry the generic field rules, so the checks run on merged helper keys.
        $request->merge([
            'station_count' => count(array_filter((array) $request->input('stations', []))),
            'linked_course' => $request->input('course_id') ?: null,
        ]);

        return [
            'station_count' => 'integer|min:'.self::MIN_STATIONS.'|max:'.self::MAX_STATIONS,
            'linked_course' => 'required_if:access,course|nullable|integer|exists:courses,id',
        ];
    }

    /** Circuit order follows the order the stations were picked in. */
    public function afterAdminSave(Request $request): void
    {
        foreach (array_values(array_filter(array_map('intval', (array) $request->input('stations', [])))) as $i => $id) {
            $this->stations()->updateExistingPivot($id, ['position' => $i + 1]);
        }
    }
}
