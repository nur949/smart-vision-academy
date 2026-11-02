<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudyBuddyProfile extends Model
{
    public const TIMES = ['morning' => 'Morning', 'afternoon' => 'Afternoon', 'evening' => 'Evening', 'night' => 'Late night'];

    public const MODES = ['online' => 'Online', 'offline' => 'In person', 'both' => 'Online or in person'];

    protected $guarded = ['id'];

    protected $casts = ['subjects' => 'array', 'is_active' => 'boolean'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function batch()
    {
        return $this->belongsTo(Batch::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    /** Higher is a better match: same batch, shared subjects, same study time, compatible mode, same branch. */
    public function scoreAgainst(self $other): int
    {
        $score = 0;
        if ($this->batch_id && $this->batch_id === $other->batch_id) {
            $score += 30;
        } elseif ($this->course_id && $this->course_id === $other->course_id) {
            $score += 15;
        }
        $score += 10 * count(array_intersect($this->subjects ?? [], $other->subjects ?? []));
        if ($this->preferred_time && $this->preferred_time === $other->preferred_time) {
            $score += 8;
        }
        if ($this->mode === $other->mode || in_array('both', [$this->mode, $other->mode], true)) {
            $score += 5;
        }
        if ($this->branch_id && $this->branch_id === $other->branch_id) {
            $score += 5;
        }
        return $score;
    }

    public function sharedSubjects(self $other): array
    {
        return array_values(array_intersect($this->subjects ?? [], $other->subjects ?? []));
    }
}
