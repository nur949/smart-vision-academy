<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LessonNote extends Model
{
    public const TYPES = ['note' => 'Note', 'bookmark' => 'Bookmark'];

    protected $guarded = ['id'];

    protected $casts = ['at_seconds' => 'integer'];

    public function lesson()
    {
        return $this->belongsTo(Lesson::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** 12:34 or 1:02:03; null when the note has no video time. */
    public function timeLabel(): ?string
    {
        return $this->at_seconds === null ? null : self::clock($this->at_seconds);
    }

    public static function clock(int $seconds): string
    {
        $h = intdiv($seconds, 3600);
        $m = intdiv($seconds % 3600, 60);
        $s = $seconds % 60;

        return $h ? sprintf('%d:%02d:%02d', $h, $m, $s) : sprintf('%d:%02d', $m, $s);
    }

    public function toClient(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'at' => $this->at_seconds,
            'time' => $this->timeLabel() ? num($this->timeLabel()) : '',
            'body' => (string) $this->body,
            'delete_url' => route('student.notes.destroy', $this->id),
        ];
    }
}
