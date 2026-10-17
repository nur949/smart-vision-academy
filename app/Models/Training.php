<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Training extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean', 'is_featured' => 'boolean', 'starts_at' => 'datetime', 'ends_at' => 'datetime',
        'registration_deadline' => 'date', 'outcomes' => 'array', 'fee' => 'decimal:2',
    ];

    public function registrations()
    {
        return $this->hasMany(TrainingRegistration::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function seatsLeft(): ?int
    {
        if (! $this->seats) {
            return null;
        }
        return max(0, $this->seats - $this->registrations()->whereIn('status', ['pending', 'approved', 'attended'])->count());
    }

    public function isOpen(): bool
    {
        $dateOpen = $this->registration_deadline
            ? $this->registration_deadline->endOfDay()->isFuture()
            : (! $this->starts_at || $this->starts_at->isFuture());
        return $this->is_active && $dateOpen && ($this->seatsLeft() === null || $this->seatsLeft() > 0);
    }
}
