<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/** One row of a study reference chart; "kind" says which chart it belongs to. */
class ReferenceEntry extends Model
{
    use HasActive;

    protected $guarded = ['id'];

    protected $casts = [
        'extra' => 'array',
        'is_active' => 'boolean',
    ];

    public const KINDS = [
        'lab_value' => 'Lab values',
        'vital_sign' => 'Vital signs',
        'ecg' => 'ECG intervals',
        'abbreviation' => 'Abbreviations',
        'term' => 'Medical terms',
        'diagnosis' => 'Nursing diagnoses',
        'icd10' => 'ICD-10 codes',
        'antibiotic' => 'Antibiotics',
        'iv_compat' => 'IV compatibility',
        'vaccine' => 'Vaccine schedule',
    ];

    public const IV_STATUSES = [
        'compatible' => 'Compatible',
        'caution' => 'Use with caution',
        'incompatible' => 'Incompatible',
    ];

    protected static function booted(): void
    {
        $flush = function (self $entry) {
            Cache::forget(self::cacheKey((string) $entry->kind));
            if ($entry->getOriginal('kind') && $entry->getOriginal('kind') !== $entry->kind) {
                Cache::forget(self::cacheKey((string) $entry->getOriginal('kind')));
            }
        };
        static::saved($flush);
        static::deleted($flush);
    }

    public static function cacheKey(string $kind): string
    {
        return 'toolref.entries.'.$kind;
    }

    /** Small charts are read whole and cached; admin edits clear the cache above. */
    public static function forKind(string $kind): Collection
    {
        // Plain arrays in the cache: the cache store refuses to unserialize objects.
        return static::hydrate(Cache::remember(self::cacheKey($kind), now()->addHours(6), fn () => static::active()
            ->where('kind', $kind)->ordered()
            ->get(['id', 'kind', 'group', 'title', 'title_bn', 'value', 'detail', 'detail_bn', 'note', 'extra'])
            ->map->getAttributes()->all()));
    }

    public function pairs(): array
    {
        return array_values(array_filter((array) $this->extra, fn ($p) => is_array($p) && ($p['label'] ?? '') !== ''));
    }

    public function lines(?string $field = 'detail'): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $this->{$field})), 'strlen'));
    }

    public function localTitle(): string
    {
        return is_bn() && $this->title_bn ? $this->title_bn : $this->title;
    }

    public function localDetail(): ?string
    {
        return is_bn() && $this->detail_bn ? $this->detail_bn : $this->detail;
    }
}
