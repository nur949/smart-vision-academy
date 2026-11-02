<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Branch extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean', 'latitude' => 'float', 'longitude' => 'float'];

    public function batches()
    {
        return $this->hasMany(Batch::class);
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function label(): string
    {
        return is_bn() ? ($this->name_bn ?: __($this->name)) : $this->name;
    }

    public function url(): string
    {
        return route('branch.show', $this->slug);
    }

    /** Admin-entered embed link when it points at Google Maps, otherwise a keyless embed built from geo or address. */
    public function mapEmbedSrc(): ?string
    {
        $host = strtolower((string) parse_url((string) $this->map_embed_url, PHP_URL_HOST));
        if (str_starts_with((string) $this->map_embed_url, 'https://') && in_array($host, ['www.google.com', 'maps.google.com', 'google.com'], true)) {
            return $this->map_embed_url;
        }
        $q = $this->latitude && $this->longitude ? $this->latitude.','.$this->longitude : $this->address;

        return $q ? 'https://maps.google.com/maps?'.http_build_query(['q' => $q, 'z' => 15, 'output' => 'embed']) : null;
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderBy('sort_order')->orderBy('name');
    }
}
