<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Free tag on bank questions (for example "Repeated", "2024 BPSC", "Pharmacology drug dose"). */
class QbTag extends Model
{
    protected $fillable = ['name', 'slug', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function questions()
    {
        return $this->belongsToMany(Question::class, 'question_qb_tag');
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    /**
     * Ids for a comma separated tag list, creating tags that do not exist yet.
     * Matching is by slug so "Cardiology" and "cardiology " are the same tag.
     */
    public static function idsFor(string $list): array
    {
        $names = collect(explode(',', $list))->map(fn ($n) => clean_dashes(trim($n)))->filter(fn ($n) => $n !== '')
            ->unique(fn ($n) => mb_strtolower($n))->take(20);

        return $names->map(function (string $name) {
            $slug = self::slugFor($name);

            return self::firstOrCreate(['slug' => $slug], ['name' => Str::limit($name, 80, ''), 'is_active' => true])->id;
        })->values()->all();
    }

    /** Bangla names produce an empty Str::slug, so keep letters of any script. */
    public static function slugFor(string $name): string
    {
        $slug = Str::slug($name);
        if ($slug === '') {
            $slug = trim(preg_replace('/[^\p{L}\p{N}]+/u', '-', mb_strtolower($name)), '-');
        }

        return Str::limit($slug ?: Str::lower(Str::random(8)), 100, '');
    }
}
