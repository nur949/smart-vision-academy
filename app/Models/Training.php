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
        'modules' => 'array', 'gallery' => 'array', 'faqs' => 'array', 'duration_hours' => 'decimal:1',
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

        return max(0, $this->seats - $this->registrations()->where('kind', 'registration')->whereIn('status', ['pending', 'correction', 'approved', 'attended'])->count());
    }

    public function isOpen(): bool
    {
        $dateOpen = $this->registration_deadline
            ? $this->registration_deadline->endOfDay()->isFuture()
            : (! $this->starts_at || $this->starts_at->isFuture());

        return $this->is_active && $dateOpen && ($this->seatsLeft() === null || $this->seatsLeft() > 0);
    }

    /** Public availability: coming_soon, completed, full, open or upcoming. */
    public function availability(): string
    {
        if ($this->status === 'coming_soon' || ! $this->starts_at) {
            return 'coming_soon';
        }
        if ($this->status === 'completed' || ($this->ends_at ?? $this->starts_at)->isPast()) {
            return 'completed';
        }
        if ($this->seatsLeft() === 0) {
            return 'full';
        }

        return $this->isOpen() ? 'open' : 'upcoming';
    }

    public function availabilityLabel(): string
    {
        return ['coming_soon' => 'Coming Soon', 'completed' => 'Completed', 'full' => 'Full', 'open' => 'Registration Open', 'upcoming' => 'Upcoming'][$this->availability()];
    }

    public function categoryLabel(): ?string
    {
        return Taxonomy::TRAINING_CATEGORIES[$this->category] ?? null;
    }

    public function isFree(): bool
    {
        return (float) $this->fee <= 0;
    }

    public function url(): string
    {
        return route('trainings.show', $this->slug);
    }
}
