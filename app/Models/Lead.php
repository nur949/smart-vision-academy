<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lead extends Model
{
    public const STATUSES = ['new' => 'New', 'contacted' => 'Contacted', 'enrolled' => 'Enrolled', 'not_interested' => 'Not interested'];

    protected $guarded = ['id'];

    protected $casts = ['consent' => 'boolean'];

    public function magnet()
    {
        return $this->belongsTo(LeadMagnet::class, 'lead_magnet_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
