<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuestionReport extends Model
{
    public const REASONS = ['wrong_answer' => 'Wrong answer', 'typo' => 'Spelling or typing error', 'explanation' => 'Explanation is wrong or missing', 'duplicate' => 'Duplicate question', 'other' => 'Other'];

    public const STATUSES = ['open' => 'Open', 'resolved' => 'Resolved', 'dismissed' => 'Dismissed'];

    protected $guarded = ['id'];

    protected $casts = ['resolved_at' => 'datetime'];

    public function question()
    {
        return $this->belongsTo(Question::class);
    }

    public function paper()
    {
        return $this->belongsTo(Paper::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Admin resolves or dismisses from the generic resource screen. */
    public function afterAdminSave($request): void
    {
        if ($this->status !== 'open' && ! $this->resolved_at) {
            $this->forceFill(['resolved_at' => now(), 'resolved_by' => $request->user()?->id])->save();
        }
    }
}
