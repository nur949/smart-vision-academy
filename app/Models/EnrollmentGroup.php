<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class EnrollmentGroup extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['discount_percent' => 'decimal:2', 'completed_at' => 'datetime'];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function members()
    {
        return $this->hasMany(EnrollmentGroupMember::class);
    }

    /** Members whose application is still alive (not rejected or cancelled). */
    public function activeMembers()
    {
        return $this->members()->whereHas('enrollment', fn ($q) => $q->whereNotIn('status', ['rejected', 'cancelled']));
    }

    public static function newCode(): string
    {
        do {
            $code = 'G'.strtoupper(Str::random(6));
        } while (self::where('code', $code)->exists());

        return $code;
    }
}
