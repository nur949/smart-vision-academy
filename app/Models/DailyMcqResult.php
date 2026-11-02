<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyMcqResult extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['date' => 'date', 'answers' => 'array', 'score' => 'integer', 'total' => 'integer'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
