<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Book cart kept in the database so we can send one reminder if it is left behind. */
class SavedCart extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['items' => 'array', 'reminded_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
