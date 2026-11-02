<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

class DrugInteraction extends Model
{
    use HasActive;

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    public const SEVERITIES = [
        'major' => 'Major',
        'moderate' => 'Moderate',
        'minor' => 'Minor',
    ];

    public function drugA(): BelongsTo
    {
        return $this->belongsTo(Drug::class, 'drug_a_id');
    }

    public function drugB(): BelongsTo
    {
        return $this->belongsTo(Drug::class, 'drug_b_id');
    }

    public function severityLabel(): string
    {
        return self::SEVERITIES[$this->severity] ?? ucfirst((string) $this->severity);
    }

    protected static function booted(): void
    {
        // The unique index only covers one order, so A+B and B+A must be caught here.
        static::saving(function (self $row) {
            $duplicate = static::query()
                ->when($row->exists, fn ($q) => $q->whereKeyNot($row->id))
                ->where(fn ($q) => $q->where(['drug_a_id' => $row->drug_a_id, 'drug_b_id' => $row->drug_b_id])
                    ->orWhere(fn ($q) => $q->where(['drug_a_id' => $row->drug_b_id, 'drug_b_id' => $row->drug_a_id])))
                ->exists();
            if ($duplicate) {
                throw ValidationException::withMessages(['drug_b_id' => 'This pair of drugs already has an interaction entry.']);
            }
        });
    }
}
