<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Model;

class OsceChecklist extends Model
{
    use HasActive;

    protected $guarded = ['id'];

    protected $casts = [
        'steps' => 'array',
        'is_active' => 'boolean',
    ];

    public function url(): string
    {
        return route('tools.clinical.osce', $this->slug);
    }
}
