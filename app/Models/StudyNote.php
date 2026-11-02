<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Model;

/** Reference notes behind the pharmacology chart, microbiology reference and pathophysiology flowcharts. */
class StudyNote extends Model
{
    use HasActive;

    public const KINDS = [
        'pharmacology' => 'Pharmacology chart',
        'microbiology' => 'Microbiology reference',
        'pathophysiology' => 'Pathophysiology flowchart',
    ];

    protected $guarded = ['id'];

    protected $casts = [
        'body' => 'array',
        'steps' => 'array',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        $forget = function () {
            foreach (array_keys(self::KINDS) as $kind) {
                cache()->forget(self::cacheKey($kind));
            }
        };
        static::saved($forget);
        static::deleted($forget);
    }

    public static function cacheKey(string $kind): string
    {
        return 'toolstudy:notes:'.$kind;
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function label(): string
    {
        return is_bn() && $this->title_bn ? $this->title_bn : $this->title;
    }
}
