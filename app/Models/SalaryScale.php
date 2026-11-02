<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Model;

class SalaryScale extends Model
{
    use HasActive;

    protected $guarded = ['id'];

    protected $casts = [
        'basic_min' => 'integer',
        'basic_max' => 'integer',
        'is_active' => 'boolean',
    ];

    public const SECTORS = [
        'govt' => 'Government',
        'private' => 'Private',
        'ngo' => 'NGO',
        'abroad' => 'Abroad',
    ];

    public function label(): string
    {
        return is_bn() && $this->title_bn ? $this->title_bn : $this->title;
    }

    public function sectorLabel(): string
    {
        return self::SECTORS[$this->sector] ?? $this->sector;
    }

    public function payRange(): ?string
    {
        if ($this->basic_min && $this->basic_max) {
            return num(number_format($this->basic_min)).' - '.num(number_format($this->basic_max));
        }
        if ($this->basic_min) {
            return num(number_format($this->basic_min));
        }

        return $this->pay_text;
    }
}
