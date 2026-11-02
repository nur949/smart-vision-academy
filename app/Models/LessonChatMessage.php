<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class LessonChatMessage extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['sent_at' => 'datetime', 'is_hidden' => 'boolean'];

    public function lesson()
    {
        return $this->belongsTo(Lesson::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeForStaff(Builder $q, User $user): Builder
    {
        return $user->isScopedInstructor() ? $q->whereHas('lesson.module.course', fn ($c) => $c->where('instructor_id', $user->id)) : $q;
    }

    /** Position in the recording for imported chats, else the Dhaka clock time it was sent. */
    public function stamp(): string
    {
        if ($this->offset_seconds !== null) {
            return gmdate($this->offset_seconds >= 3600 ? 'H:i:s' : 'i:s', $this->offset_seconds);
        }
        return $this->sent_at ? dhaka_time($this->sent_at, 'h:i A') : '';
    }

    public function toChat(): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'body' => $this->body, 'time' => $this->stamp()];
    }
}
