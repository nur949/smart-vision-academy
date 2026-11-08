<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\Request;

/** A skills checklist that also serves as an OSCE station. */
class OsceChecklist extends Model
{
    use HasActive;

    public const TYPES = [
        'history' => 'History taking',
        'examination' => 'Physical examination',
        'procedure' => 'Procedure',
        'communication' => 'Communication',
        'reasoning' => 'Clinical reasoning',
        'counselling' => 'Counselling',
    ];

    protected $guarded = ['id'];

    protected $casts = [
        'steps' => 'array',
        'items' => 'array',
        'is_active' => 'boolean',
        'duration_minutes' => 'integer',
        'rating_max' => 'integer',
        'pass_percent' => 'integer',
    ];

    public function url(): string
    {
        return route('tools.clinical.osce', $this->slug);
    }

    public function exams(): BelongsToMany
    {
        return $this->belongsToMany(OsceExam::class, 'osce_exam_station')->withPivot('position');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->station_type] ?? self::TYPES['procedure'];
    }

    /**
     * Checklist items with marks: [['label' => ..., 'marks' => float]].
     * Items with marks win; older checklists fall back to their steps at one mark each.
     */
    public function stationItems(): array
    {
        $items = [];
        foreach ((array) $this->items as $row) {
            $label = trim((string) ($row['label'] ?? ''));
            if ($label !== '') {
                $marks = (float) ($row['value'] ?? 1);
                $items[] = ['label' => $label, 'marks' => $marks > 0 ? min($marks, 20) : 1.0];
            }
        }
        if ($items) {
            return $items;
        }
        foreach ((array) $this->steps as $step) {
            if (is_string($step) && trim($step) !== '') {
                $items[] = ['label' => trim($step), 'marks' => 1.0];
            }
        }

        return $items;
    }

    public function totalMarks(): float
    {
        return (float) array_sum(array_column($this->stationItems(), 'marks'));
    }

    /** What an attempt keeps of this station, frozen at the start. */
    public function snapshot(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'type' => array_key_exists((string) $this->station_type, self::TYPES) ? $this->station_type : 'procedure',
            'instructions' => (string) ($this->candidate_instructions ?: $this->description),
            'scenario' => (string) $this->examiner_scenario,
            'minutes' => max(1, min(60, (int) ($this->duration_minutes ?: 10))),
            'items' => $this->stationItems(),
            'rating_max' => max(0, min(10, (int) $this->rating_max)),
            'pass_percent' => max(0, min(100, (int) ($this->pass_percent ?? 60))),
        ];
    }

    public static function adminRules(Request $request): array
    {
        return [
            'items_values.*' => 'nullable|numeric|min:0|max:20',
        ];
    }

    /** Keep the public one-at-a-time checklist page in step with the marked items. */
    public function afterAdminSave(Request $request): void
    {
        $labels = array_column($this->stationItems(), 'label');
        if (array_filter((array) $this->items) && $labels !== (array) $this->steps) {
            $this->steps = $labels;
            $this->saveQuietly();
        }
    }
}
