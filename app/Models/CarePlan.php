<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CarePlan extends Model
{
    protected $guarded = ['id'];

    public const FIELDS = ['title', 'patient_summary', 'diagnosis_entry_id', 'assessment', 'diagnosis', 'goals', 'interventions', 'rationale', 'evaluation'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function diagnosisEntry(): BelongsTo
    {
        return $this->belongsTo(ReferenceEntry::class, 'diagnosis_entry_id');
    }
}
