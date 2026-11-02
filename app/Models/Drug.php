<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class Drug extends Model
{
    use HasActive;

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    public const CACHE_KEY = 'toolref.drugs';

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    /** Id and name list for the interaction checker picker. */
    public static function pickList(): Collection
    {
        return static::hydrate(Cache::remember(self::CACHE_KEY, now()->addHours(6), fn () => static::active()
            ->orderBy('generic_name')->get(['id', 'generic_name', 'slug', 'drug_class'])
            ->map->getAttributes()->all()));
    }

    public function url(): string
    {
        return route('tools.reference.drug', $this->slug);
    }
}
