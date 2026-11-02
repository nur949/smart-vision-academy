<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class GovNotice extends Model
{
    use HasActive;

    protected $guarded = ['id'];

    protected $casts = [
        'published_on' => 'date',
        'is_active' => 'boolean',
    ];

    public const SOURCES = [
        'bnmc' => 'BNMC',
        'dgnm' => 'DGNM',
        'dghs' => 'DGHS',
        'bpsc' => 'BPSC',
        'mohfw' => 'MoHFW',
        'other' => 'Other',
    ];

    protected static function booted(): void
    {
        static::saving(function (GovNotice $notice) {
            $notice->url_hash = sha1((string) $notice->url);
        });
    }

    public function feedSource()
    {
        return $this->belongsTo(FeedSource::class);
    }

    public function scopeLatestFirst(Builder $q): Builder
    {
        return $q->orderByDesc('published_on')->orderByDesc('id');
    }

    public function sourceLabel(): string
    {
        return self::SOURCES[$this->source] ?? $this->source;
    }

    public static function adminRules(Request $request): array
    {
        return ['url' => 'required|url:http,https|max:500'];
    }
}
