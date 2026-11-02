<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Model;

class Alumnus extends Model
{
    use HasActive;

    public const SOURCES = ['admin' => 'Added by admin', 'self' => 'Sent by the student'];

    protected $table = 'alumni';

    protected $guarded = ['id'];

    protected $hidden = ['phone'];

    protected $casts = ['is_active' => 'boolean', 'consent' => 'boolean', 'latitude' => 'float', 'longitude' => 'float'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function isAbroad(): bool
    {
        return strcasecmp(trim((string) $this->country), 'Bangladesh') !== 0;
    }

    public function place(): string
    {
        return collect([$this->city, $this->country])->filter()->implode(', ');
    }

    protected static function booted(): void
    {
        static::saved(fn () => cache()->forget('alumni.overview'));
        static::deleted(fn () => cache()->forget('alumni.overview'));
    }
}
