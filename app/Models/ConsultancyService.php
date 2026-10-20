<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Model;

class ConsultancyService extends Model
{
    use HasActive;

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean', 'support' => 'array', 'process' => 'array', 'faqs' => 'array'];

    public function articles()
    {
        return $this->hasMany(CareerPost::class);
    }

    public function url(): string
    {
        return route('services.show', $this->slug);
    }

    public function groupLabel(): string
    {
        return Taxonomy::SERVICE_GROUPS[$this->group] ?? 'Service';
    }
}
