<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Model;

class EmployerPackage extends Model
{
    use HasActive;

    protected $guarded = ['id'];

    protected $casts = ['price' => 'decimal:2', 'is_active' => 'boolean'];

    public function label(): string
    {
        return is_bn() && $this->name_bn ? $this->name_bn : $this->name;
    }
}
