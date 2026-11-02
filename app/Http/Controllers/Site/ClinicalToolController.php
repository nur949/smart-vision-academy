<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\EducationLeaflet;
use App\Models\OsceChecklist;
use App\Models\ReferenceEntry;
use Illuminate\Http\Request;

/** Study tools: printable clinical practice templates, OSCE checklists and patient leaflets. */
class ClinicalToolController extends Controller
{
    /** slug => [title, one-line description, icon] */
    public const PAGES = [
        'care-plan' => ['Nursing care plan builder', 'Build a care plan step by step: assessment, diagnosis, goals, interventions, rationale and evaluation.', 'clipboard'],
        'sbar' => ['SBAR handover template', 'Situation, background, assessment and recommendation: a clear way to call a doctor or hand over a patient.', 'message'],
        'rotation-diary' => ['Clinical rotation diary', 'Keep a dated record of your ward postings, the skills you practised and what you learned.', 'calendar'],
        'osce' => ['OSCE skills checklists', 'Step-by-step checklists for common nursing skills. Tick each step and see your score.', 'clipboard-check'],
        'patient-assessment' => ['Patient assessment form', 'A head-to-toe nursing assessment form you can fill on screen or print for the ward.', 'stethoscope'],
        'mar' => ['Medication administration record', 'A printable MAR sheet for practice: drug, dose, route, time, and the nurse who gave it.', 'pill'],
        'shift-handover' => ['Shift handover template', 'A bedside handover sheet for several patients so nothing is missed between shifts.', 'refresh'],
        'discharge-planning' => ['Discharge planning template', 'Plan a safe discharge: medicines, follow-up, warning signs and teaching given.', 'log-out'],
        'leaflets' => ['Patient education leaflets in Bangla', 'Simple Bangla leaflets to print and give to patients and families.', 'file-text'],
    ];

    public function index()
    {
        return view('site.toolref.clinical.index', ['pages' => self::PAGES]);
    }

    public function show(Request $request, string $slug)
    {
        [$title, $text] = self::PAGES[$slug] ?? abort(404);
        $data = compact('slug', 'title', 'text');

        if ($slug === 'care-plan') {
            $data['library'] = self::diagnosisLibrary();
        } elseif ($slug === 'osce') {
            $data['checklists'] = OsceChecklist::active()->ordered()->get(['id', 'title', 'slug', 'category', 'description', 'steps']);
        } elseif ($slug === 'leaflets') {
            $data['leaflets'] = EducationLeaflet::active()->ordered()->get(['id', 'title', 'title_en', 'slug', 'summary']);
        }

        return view('site.toolref.clinical.'.$slug, $data);
    }

    public function osce(string $slug)
    {
        $checklist = OsceChecklist::active()->where('slug', $slug)->firstOrFail();
        $others = OsceChecklist::active()->whereKeyNot($checklist->id)->ordered()->limit(8)->get(['id', 'title', 'slug', 'category']);

        return view('site.toolref.clinical.osce-show', compact('checklist', 'others'));
    }

    public function leaflet(string $slug)
    {
        $leaflet = EducationLeaflet::active()->where('slug', $slug)->firstOrFail();
        $others = EducationLeaflet::active()->whereKeyNot($leaflet->id)->ordered()->get(['id', 'title', 'title_en', 'slug']);

        return view('site.toolref.clinical.leaflet', compact('leaflet', 'others'));
    }

    /** Compact diagnosis data the care plan builder uses to pre-fill a plan. */
    public static function diagnosisLibrary(): array
    {
        return ReferenceEntry::forKind('diagnosis')->map(fn (ReferenceEntry $d) => [
            'id' => $d->id,
            'title' => $d->title,
            'related' => (string) $d->value,
            'signs' => implode('; ', $d->lines('detail')),
            'goal' => (string) $d->note,
            'interventions' => implode("\n", array_column($d->pairs(), 'label')),
            'rationale' => implode("\n", array_column($d->pairs(), 'value')),
        ])->values()->all();
    }
}
