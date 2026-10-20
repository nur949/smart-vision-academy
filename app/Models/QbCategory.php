<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Model;

class QbCategory extends Model
{
    use HasActive;

    public const GROUPS = ['admission' => 'Admission', 'jobs' => 'Jobs and Recruitment', 'academic' => 'Academic', 'licensing' => 'Licensing'];

    public const GROUPS_BN = ['admission' => 'ভর্তি', 'jobs' => 'চাকরি ও নিয়োগ', 'academic' => 'একাডেমিক', 'licensing' => 'লাইসেন্সিং'];

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('name');
    }

    public function papers()
    {
        return $this->belongsToMany(Paper::class, 'paper_qb_category');
    }

    public function label(): string
    {
        return is_bn() ? ($this->name_bn ?: __($this->name)) : $this->name;
    }

    public function getFullNameAttribute(): string
    {
        return ($this->parent ? $this->parent->name.' / ' : (self::GROUPS[$this->group] ?? '').' / ').$this->name;
    }

    /** This category and every descendant (any depth). */
    public function familyIds(): array
    {
        $ids = [$this->id];
        $frontier = [$this->id];
        while ($frontier) {
            $frontier = self::whereIn('parent_id', $frontier)->pluck('id')->all();
            $ids = array_merge($ids, $frontier);
        }

        return $ids;
    }

    public static function groupLabel(string $group): string
    {
        return is_bn() ? (self::GROUPS_BN[$group] ?? $group) : (self::GROUPS[$group] ?? $group);
    }
}
