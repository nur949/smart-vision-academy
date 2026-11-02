<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EnrollmentGroupMember extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['discount_amount' => 'decimal:2', 'credited_at' => 'datetime'];

    public function group()
    {
        return $this->belongsTo(EnrollmentGroup::class, 'enrollment_group_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function enrollment()
    {
        return $this->belongsTo(Enrollment::class);
    }
}
