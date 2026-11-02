<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ForumReport extends Model
{
    public const REASONS = [
        'spam' => 'Spam or advertising',
        'abuse' => 'Rude or abusive',
        'wrong' => 'Wrong or harmful information',
        'leak' => 'Leaked exam paper or copied content',
        'other' => 'Something else',
    ];

    public const STATUSES = ['open' => 'Open', 'resolved' => 'Resolved', 'dismissed' => 'Dismissed'];

    protected $guarded = ['id'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function question()
    {
        return $this->belongsTo(ForumQuestion::class, 'question_id');
    }

    public function answer()
    {
        return $this->belongsTo(ForumAnswer::class, 'answer_id');
    }

    public function getReportedTextAttribute(): string
    {
        return (string) ($this->answer_id ? $this->answer?->body : $this->question?->title);
    }

    /** Lets the admin list link straight to the reported question. */
    public function getSlugAttribute(): ?string
    {
        return $this->question?->slug;
    }

    public function getTargetAttribute(): string
    {
        return $this->answer_id ? 'Answer #'.$this->answer_id : 'Question #'.$this->question_id;
    }
}
