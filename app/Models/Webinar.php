<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Webinar extends Model
{
    use HasActive;

    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean', 'registration_open' => 'boolean', 'is_sample' => 'boolean',
        'starts_at' => 'datetime', 'reminder_sent_at' => 'datetime',
    ];

    public function registrations()
    {
        return $this->hasMany(WebinarRegistration::class);
    }

    public function endsAt(): Carbon
    {
        return $this->starts_at->copy()->addMinutes($this->duration_minutes ?: 60);
    }

    public function isPast(): bool
    {
        return $this->endsAt()->isPast();
    }

    public function isLive(): bool
    {
        return $this->starts_at->isPast() && ! $this->isPast();
    }

    public function canRegister(): bool
    {
        return $this->registration_open && ! $this->isPast();
    }

    /** The join link opens to registered people 30 minutes before the start. */
    public function joinOpen(): bool
    {
        return $this->platform_url && $this->starts_at->copy()->subMinutes(30)->isPast() && ! $this->isPast();
    }

    public function scopeUpcoming(Builder $q): Builder
    {
        return $q->where('starts_at', '>', now()->subHours(4))->orderBy('starts_at');
    }

    public function url(): string
    {
        return route('webinars.show', $this->slug);
    }
}
