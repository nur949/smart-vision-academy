<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Model;

class Mnemonic extends Model
{
    use HasActive;

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    protected static function booted(): void
    {
        $forget = function () {
            cache()->forget('toolstudy:mnemonic-count');
            cache()->forget('toolstudy:mnemonic-subjects');
        };
        static::saved($forget);
        static::deleted($forget);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    /** The expansion is stored one line per letter. */
    public function lines(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $this->expansion)), 'strlen'));
    }

    public function tagList(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->tags)), 'strlen'));
    }
}
