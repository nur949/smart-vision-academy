<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Model;

/** Logos shown in the home page partner strip (institutions, payment and delivery partners). */
class Partner extends Model
{
    use HasActive;

    public const TYPES = ['institution' => 'Institution', 'payment' => 'Payment', 'delivery' => 'Delivery', 'other' => 'Other'];

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];
}
