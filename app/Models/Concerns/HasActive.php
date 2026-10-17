<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/** Shared scopes for content with is_active and sort_order columns. */
trait HasActive
{
    public function scopeActive(Builder $q): Builder
    {
        return $q->where($this->getTable().'.is_active', true);
    }

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderBy($this->getTable().'.sort_order')->orderBy($this->getTable().'.id');
    }
}
