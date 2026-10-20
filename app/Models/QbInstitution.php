<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Model;

class QbInstitution extends Model
{
    use HasActive;

    public const KINDS = [
        'commission' => 'Public service commission', 'directorate' => 'Directorate', 'ministry' => 'Ministry / department',
        'autonomous' => 'Autonomous organisation', 'ngo' => 'NGO / private', 'university' => 'University',
        'college' => 'College / institute', 'council' => 'Council / licensing body',
    ];

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    public function papers()
    {
        return $this->hasMany(Paper::class);
    }

    public function label(): string
    {
        return is_bn() ? ($this->name_bn ?: __($this->name)) : $this->name;
    }
}
