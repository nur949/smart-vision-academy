<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Model;

class Faq extends Model
{
    use HasActive;

    public const GROUPS = ['general' => 'General', 'admission' => 'Admission and payment', 'lms' => 'Classes and LMS', 'exam' => 'Exams', 'books' => 'Books and delivery'];

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];
}
