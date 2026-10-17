<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['properties' => 'array'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Record an administrative action (audit trail). */
    public static function record(string $action, ?Model $subject = null, ?string $description = null, array $properties = []): self
    {
        return self::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'description' => $description ? mb_substr($description, 0, 500) : null,
            'properties' => $properties ?: null,
            'ip' => request()?->ip(),
        ]);
    }

    public function subjectLabel(): string
    {
        return $this->subject_type ? class_basename($this->subject_type).' #'.$this->subject_id : '';
    }
}
