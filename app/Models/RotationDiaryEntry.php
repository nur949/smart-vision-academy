<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RotationDiaryEntry extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['entry_date' => 'date'];

    public const SHIFTS = [
        'morning' => 'Morning',
        'evening' => 'Evening',
        'night' => 'Night',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
