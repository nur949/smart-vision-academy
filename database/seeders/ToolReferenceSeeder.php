<?php

namespace Database\Seeders;

use App\Models\Drug;
use App\Models\DrugInteraction;
use App\Models\EducationLeaflet;
use App\Models\OsceChecklist;
use App\Models\ReferenceEntry;
use Database\Seeders\ToolReference\ClinicalData;
use Database\Seeders\ToolReference\DrugData;
use Database\Seeders\ToolReference\ReferenceData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Starter content for the study tools. Safe to run again: rows are matched on
 * their natural key and updated, never duplicated. Staff edit everything later
 * from Admin > Study tools.
 */
class ToolReferenceSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $this->entries();
            $this->drugs();
            $this->checklists();
            $this->leaflets();
        });

        foreach (array_keys(ReferenceEntry::KINDS) as $kind) {
            Cache::forget(ReferenceEntry::cacheKey($kind));
        }
        Cache::forget(Drug::CACHE_KEY);
    }

    protected function entries(): void
    {
        $sets = [
            'lab_value' => ReferenceData::labValues(),
            'vital_sign' => ReferenceData::vitalSigns(),
            'ecg' => ReferenceData::ecg(),
            'abbreviation' => ReferenceData::abbreviations(),
            'term' => ReferenceData::terms(),
            'diagnosis' => ClinicalData::diagnoses(),
            'icd10' => ReferenceData::icd10(),
            'antibiotic' => DrugData::antibiotics(),
            'iv_compat' => DrugData::ivCompatibility(),
            'vaccine' => ReferenceData::vaccines(),
        ];

        foreach ($sets as $kind => $rows) {
            foreach (array_values($rows) as $i => $row) {
                $key = ['kind' => $kind, 'title' => $row['title']];
                if ($kind === 'iv_compat') {
                    $key['value'] = $row['value'];
                }
                ReferenceEntry::updateOrCreate($key, $row + ['sort_order' => ($i + 1) * 10, 'is_active' => true]);
            }
        }
    }

    protected function drugs(): void
    {
        $ids = [];
        foreach (DrugData::drugs() as $i => $row) {
            $slug = Str::slug($row['generic_name']);
            $ids[$row['generic_name']] = Drug::updateOrCreate(['slug' => $slug], $row + ['sort_order' => $i, 'is_active' => true])->id;
        }

        foreach (DrugData::interactions() as [$a, $b, $severity, $effect, $action]) {
            $pair = ['drug_a_id' => $ids[$a], 'drug_b_id' => $ids[$b]];
            $existing = DrugInteraction::where($pair)
                ->orWhere(fn ($q) => $q->where(['drug_a_id' => $ids[$b], 'drug_b_id' => $ids[$a]]))
                ->first();
            ($existing ?? new DrugInteraction($pair))
                ->fill(['severity' => $severity, 'effect' => $effect, 'nursing_action' => $action, 'is_active' => true])
                ->save();
        }
    }

    protected function checklists(): void
    {
        foreach (ClinicalData::osce() as $i => $row) {
            OsceChecklist::updateOrCreate(['slug' => Str::slug($row['title'])], $row + ['sort_order' => $i, 'is_active' => true]);
        }
    }

    protected function leaflets(): void
    {
        foreach (ClinicalData::leaflets() as $i => $row) {
            EducationLeaflet::updateOrCreate(['slug' => Str::slug($row['title_en'])], $row + ['sort_order' => $i, 'is_active' => true]);
        }
    }
}
