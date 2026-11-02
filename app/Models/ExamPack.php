<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Model;

class ExamPack extends Model
{
    use HasActive;

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean', 'price' => 'decimal:2', 'discount_price' => 'decimal:2', 'validity_days' => 'integer'];

    public function exams()
    {
        return $this->belongsToMany(Exam::class, 'exam_pack_exam');
    }

    public function purchases()
    {
        return $this->hasMany(ExamPurchase::class);
    }

    public function price(): float
    {
        return (float) ($this->discount_price !== null && (float) $this->discount_price < (float) $this->price ? $this->discount_price : $this->price);
    }

    public function hasDiscount(): bool
    {
        return $this->discount_price !== null && (float) $this->discount_price < (float) $this->price;
    }

    public function displayTitle(): string
    {
        return is_bn() && $this->title_bn ? $this->title_bn : $this->title;
    }
}
