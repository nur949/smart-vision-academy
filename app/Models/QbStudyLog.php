<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QbStudyLog extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = ['day' => 'date'];

    /** Add study seconds and answered/correct counts to today's row. */
    public static function track(int $userId, int $seconds, int $answered = 0, int $correct = 0): void
    {
        $day = now('Asia/Dhaka')->toDateString();
        $row = self::firstOrCreate(['user_id' => $userId, 'day' => $day]);
        $row->increment('seconds', max(0, min($seconds, 600)), ['answered' => $row->answered + $answered, 'correct' => $row->correct + $correct]);
    }
}
