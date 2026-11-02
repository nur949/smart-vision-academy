<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;

/**
 * Staff users only, so the blog "Author" dropdown in the admin does not list
 * every student account.
 */
class PostAuthor extends User
{
    protected $table = 'users';

    protected static function booted(): void
    {
        static::addGlobalScope('staff', fn (Builder $q) => $q->where('role', '!=', 'student'));
    }
}
