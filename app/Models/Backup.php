<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Backup extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['restored_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function path(): string
    {
        return storage_path('app/backups/'.$this->filename);
    }
}
