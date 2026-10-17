<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasActive;

    public const TYPES = ['course' => 'Coaching', 'book' => 'Publications'];

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    /** Name in the visitor's language (English name when the site is in English and one is set). */
    public function label(): string
    {
        return ! is_bn() && $this->name_en ? $this->name_en : (string) $this->name;
    }

    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Category::class, 'parent_id')->ordered();
    }

    public function courses()
    {
        return $this->hasMany(Course::class);
    }

    public function books()
    {
        return $this->hasMany(Book::class);
    }

    public function scopeOfType($q, string $type)
    {
        return $q->where('type', $type);
    }

    /** Name with its group, for admin dropdowns. */
    public function getFullNameAttribute(): string
    {
        return $this->parent ? $this->parent->name.' / '.$this->name : $this->name;
    }

    /** Ids of this category and its children, for filtering listings. */
    public function familyIds(): array
    {
        return array_merge([$this->id], $this->children()->pluck('id')->all());
    }
}
