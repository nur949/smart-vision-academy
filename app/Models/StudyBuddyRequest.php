<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudyBuddyRequest extends Model
{
    public const STATUSES = ['pending' => 'Waiting', 'accepted' => 'Accepted', 'declined' => 'Declined'];

    protected $guarded = ['id'];

    protected $casts = ['responded_at' => 'datetime'];

    public function from()
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    public function to()
    {
        return $this->belongsTo(User::class, 'to_user_id');
    }
}
