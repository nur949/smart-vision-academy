<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Model;

class CareerPost extends Model
{
    use HasActive;

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean', 'is_featured' => 'boolean', 'deadline' => 'date'];

    public function service()
    {
        return $this->belongsTo(ConsultancyService::class, 'consultancy_service_id');
    }

    /** Open/closed for deadline-based items (scholarships, opportunities); null when no deadline. */
    public function isOpen(): ?bool
    {
        return $this->deadline ? $this->deadline->endOfDay()->isFuture() : null;
    }

    public function typeLabel(): string
    {
        return Taxonomy::CAREER_TYPES[$this->type] ?? ucfirst($this->type);
    }
}
