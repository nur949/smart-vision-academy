<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class QrCode extends Model
{
    public const TARGETS = [
        'resource' => 'Resource (video, PDF, supplement)', 'exam' => 'Exam / model test', 'book' => 'Book page',
        'course' => 'Course page', 'page' => 'Website page', 'url' => 'Any web address',
    ];

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean', 'last_scanned_at' => 'datetime'];

    protected static function booted(): void
    {
        static::creating(function (QrCode $qr) {
            if (! $qr->code) {
                do {
                    $code = Str::upper(Str::random(7));
                } while (self::where('code', $code)->exists());
                $qr->code = $code;
            }
        });
    }

    public function book()
    {
        return $this->belongsTo(Book::class);
    }

    public function scans()
    {
        return $this->hasMany(QrScan::class);
    }

    /** The permanent address printed in books. It never changes. */
    public function permanentUrl(): string
    {
        return route('qr.go', $this->code);
    }

    public function target(): ?Model
    {
        return match ($this->target_type) {
            'resource' => Resource::find($this->target_id),
            'exam' => Exam::find($this->target_id),
            'book' => Book::find($this->target_id),
            'course' => Course::find($this->target_id),
            'page' => Page::find($this->target_id),
            default => null,
        };
    }

    /** Current destination URL, or null when the target is missing. */
    public function destination(): ?string
    {
        if ($this->target_type === 'url') {
            return $this->target_url ?: null;
        }
        $t = $this->target();
        if (! $t) {
            return null;
        }
        return match ($this->target_type) {
            'resource' => route('resources.show', $t->slug),
            'exam' => route('exams.show', $t->slug),
            'book' => route('books.show', $t->slug),
            'course' => route('courses.show', $t->slug),
            'page' => route('page', $t->slug),
        };
    }

    public function targetLabel(): string
    {
        if ($this->target_type === 'url') {
            return (string) $this->target_url;
        }
        $t = $this->target();
        return (self::TARGETS[$this->target_type] ?? $this->target_type).': '.($t?->title ?? 'missing');
    }
}
