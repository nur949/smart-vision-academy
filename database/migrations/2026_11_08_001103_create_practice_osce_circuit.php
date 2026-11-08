<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Turns the four seeded skills checklists into stations (task card, examiner
 * notes, one mark per existing step) and builds one practice circuit from them.
 * Only fills empty fields, so anything the office already wrote is kept.
 */
return new class extends Migration
{
    private const SLUG = 'practice-osce-core-nursing-skills';

    private const STATIONS = [
        'hand-washing-with-soap-and-water' => [
            'station_type' => 'procedure',
            'duration_minutes' => 5,
            'candidate_instructions' => 'You are a staff nurse on a medical ward and are about to give care to a patient. Wash your hands with soap and running water as you would before patient care. Tell the examiner when you have finished.',
            'examiner_scenario' => 'No patient is needed. A sink with running water, liquid soap, single-use paper towels and a pedal bin are ready. Watch every step without prompting. Mark a step done only when it is complete.',
        ],
        'measuring-blood-pressure-manually' => [
            'station_type' => 'examination',
            'duration_minutes' => 10,
            'candidate_instructions' => 'An adult patient has come to the outpatient clinic for a routine check. Measure the blood pressure manually on the upper arm, tell the patient the reading and record it.',
            'examiner_scenario' => 'Standardised patient: a calm adult seated in a chair, happy to take part. Give a name and date of birth when asked. A manual sphygmomanometer with adult cuffs of more than one size, a stethoscope and an observation chart are ready. Accept the reading the candidate measures.',
        ],
        'giving-an-intramuscular-injection' => [
            'station_type' => 'procedure',
            'duration_minutes' => 10,
            'candidate_instructions' => 'An intramuscular injection has been prescribed for an adult patient on the ward. Check the prescription, prepare the drug and give the injection on the training pad. Say your checks out loud.',
            'examiner_scenario' => 'Use an injection training pad or manikin, never a real person. Provide a prescription chart, a labelled ampoule of water for injection standing in for the drug, syringes, needles, alcohol swabs, gloves, a tray and a sharps box. Ask the candidate which site they chose and why.',
        ],
        'simple-wound-dressing' => [
            'station_type' => 'procedure',
            'duration_minutes' => 10,
            'candidate_instructions' => 'A patient is on the third day after an abdominal operation and the dressing is due to be changed. Change the dressing on the manikin using aseptic technique, then record what you see.',
            'examiner_scenario' => 'Manikin or wound model with a clean surgical wound. A dressing trolley, sterile dressing pack, normal saline, clean and sterile gloves, a dressing, tape and waste bags are ready. If asked, the wound is clean and dry with no sign of infection.',
        ],
    ];

    public function up(): void
    {
        $now = now();

        foreach (self::STATIONS as $slug => $fields) {
            $row = DB::table('osce_checklists')->where('slug', $slug)->first(['id', 'steps', 'items', 'candidate_instructions', 'examiner_scenario']);
            if (! $row) {
                continue;
            }
            $update = ['station_type' => $fields['station_type'], 'duration_minutes' => $fields['duration_minutes'], 'updated_at' => $now];
            if (blank($row->candidate_instructions)) {
                $update['candidate_instructions'] = $fields['candidate_instructions'];
            }
            if (blank($row->examiner_scenario)) {
                $update['examiner_scenario'] = $fields['examiner_scenario'];
            }
            $steps = array_values(array_filter((array) json_decode((string) $row->steps, true), fn ($s) => is_string($s) && trim($s) !== ''));
            if (blank(json_decode((string) $row->items, true)) && $steps) {
                $update['items'] = json_encode(array_map(fn ($s) => ['label' => $s, 'value' => '1'], $steps), JSON_UNESCAPED_UNICODE);
            }
            DB::table('osce_checklists')->where('id', $row->id)->update($update);
        }

        if (DB::table('osce_exams')->where('slug', self::SLUG)->exists()) {
            return;
        }

        $preferred = DB::table('osce_checklists')->where('is_active', true)->whereIn('slug', array_keys(self::STATIONS))->pluck('id', 'slug');
        $ids = collect(array_keys(self::STATIONS))->map(fn ($s) => $preferred[$s] ?? null)->filter()->values();
        if ($ids->count() < 4) {
            $ids = DB::table('osce_checklists')->where('is_active', true)->orderBy('sort_order')->orderBy('id')->limit(8)->pluck('id');
        }
        if ($ids->count() < 4) {
            return;
        }

        $examId = DB::table('osce_exams')->insertGetId([
            'title' => 'Practice OSCE circuit: core nursing skills',
            'slug' => self::SLUG,
            'description' => 'A practice circuit for self or peer assessment, not an official exam. Four stations from the OSCE skills checklists: hand washing, manual blood pressure, an intramuscular injection and a simple wound dressing. Ask a friend to read the examiner notes and act as the patient, or mark yourself honestly after each station.',
            'mode' => 'practice',
            'access' => 'free',
            'pass_percent' => 60,
            'sort_order' => 0,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        foreach ($ids as $i => $id) {
            DB::table('osce_exam_station')->insert(['osce_exam_id' => $examId, 'osce_checklist_id' => $id, 'position' => $i + 1]);
        }
    }

    public function down(): void
    {
        $id = DB::table('osce_exams')->where('slug', self::SLUG)->value('id');
        if ($id && ! DB::table('osce_attempts')->where('osce_exam_id', $id)->exists()) {
            DB::table('osce_exams')->where('id', $id)->delete();
        }
    }
};
