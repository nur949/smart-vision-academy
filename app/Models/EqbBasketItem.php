<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One question a learner picked for their next question paper (E-Question Builder). */
class EqbBasketItem extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'question_id'];

    public function question()
    {
        return $this->belongsTo(Question::class);
    }
}
