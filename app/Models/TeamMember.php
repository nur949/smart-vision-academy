<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Model;

class TeamMember extends Model
{
    use HasActive;

    public const GROUPS = ['faculty' => 'Faculty / instructor', 'leadership' => 'Leadership', 'advisor' => 'Advisor'];

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];
}
