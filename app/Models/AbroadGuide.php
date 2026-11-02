<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Model;

class AbroadGuide extends Model
{
    use HasActive;

    protected $guarded = ['id'];

    protected $casts = [
        'requirements' => 'array',
        'exams' => 'array',
        'steps' => 'array',
        'links' => 'array',
        'is_active' => 'boolean',
    ];

    public function courses()
    {
        return $this->belongsToMany(Course::class, 'abroad_guide_course');
    }

    public function url(): string
    {
        return route('abroad.show', $this->slug);
    }

    /** Only http(s) links from the admin key/value list reach the page. */
    public function officialLinks(): array
    {
        return array_values(array_filter((array) $this->links, fn ($l) => preg_match('#^https?://#i', (string) ($l['value'] ?? ''))));
    }
}
