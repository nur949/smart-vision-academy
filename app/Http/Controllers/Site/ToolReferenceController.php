<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Drug;
use App\Models\DrugInteraction;
use App\Models\EducationLeaflet;
use App\Models\OsceChecklist;
use App\Models\ReferenceEntry;
use Illuminate\Http\Request;

/** Study tools: reference charts, drug reference and the interaction checker. */
class ToolReferenceController extends Controller
{
    /** slug => [title, one-line description, icon, reference_entries kind or null] */
    public const PAGES = [
        'lab-values' => ['Normal lab values', 'Adult reference ranges for blood count, electrolytes, kidney, liver, sugar, lipid and urine tests.', 'microscope', 'lab_value'],
        'vital-signs' => ['Vital signs by age', 'Normal heart rate, breathing rate, blood pressure and temperature from newborn to older adult.', 'heart-pulse', 'vital_sign'],
        'ecg' => ['Normal ECG pattern', 'The waves and intervals of a normal ECG, their normal values and what each one shows.', 'pulse', 'ecg'],
        'drugs' => ['Drug reference', 'Common drugs used in Bangladesh: class, uses, usual adult dose, side effects and nursing points.', 'pill', null],
        'drug-interactions' => ['Drug interaction checker', 'Pick two or more drugs to see known interactions, how serious they are and what the nurse should do.', 'alert', null],
        'abbreviations' => ['Medical abbreviations', 'Abbreviations used in prescriptions, charts and ward notes, with their meaning in Bangla.', 'list', 'abbreviation'],
        'terminology' => ['Medical terminology dictionary', 'Search medical terms in English or Bangla and read a short meaning in both languages.', 'book-open', 'term'],
        'nursing-diagnoses' => ['Nursing diagnosis library', 'Common nursing diagnoses written by the Academy, with defining characteristics, outcomes and sample interventions.', 'clipboard', 'diagnosis'],
        'icd-10' => ['ICD-10 code lookup', 'Find the ICD-10 code for common diseases and conditions seen in Bangladeshi hospitals.', 'tag', 'icd10'],
        'antibiotics' => ['Common antibiotic chart', 'Class, common uses, side effects and nursing points for antibiotics used on Bangladeshi wards.', 'pill', 'antibiotic'],
        'iv-compatibility' => ['IV fluid compatibility table', 'Which common drugs can run with which IV fluids, and which must never share a line.', 'droplet', 'iv_compat'],
        'vaccine-schedule' => ['EPI vaccine schedule', 'The Bangladesh EPI schedule for children and Td for women, with dose, route and site.', 'shield-check', 'vaccine'],
    ];

    private const SEARCHABLE = ['abbreviation', 'term', 'icd10'];

    public function index()
    {
        return view('site.toolref.reference.index', ['pages' => self::PAGES]);
    }

    public function show(Request $request, string $slug)
    {
        [$title, $text, , $kind] = self::PAGES[$slug] ?? abort(404);
        $data = compact('slug', 'title', 'text');

        if ($slug === 'drugs') {
            return $this->drugs($request, $data);
        }
        if ($slug === 'drug-interactions') {
            return $this->interactions($request, $data);
        }

        if (in_array($kind, self::SEARCHABLE, true)) {
            $q = $this->term($request);
            $data['q'] = $q;
            $data['entries'] = ReferenceEntry::active()->where('kind', $kind)
                ->when($q !== '', fn ($w) => $w->where(fn ($s) => $s
                    ->where('title', 'like', "%{$this->like($q)}%")
                    ->orWhere('title_bn', 'like', "%{$this->like($q)}%")
                    ->orWhere('value', 'like', "%{$this->like($q)}%")
                    ->orWhere('detail_bn', 'like', "%{$this->like($q)}%")))
                ->orderBy('title')
                ->paginate(40, ['id', 'group', 'title', 'title_bn', 'value', 'detail', 'detail_bn', 'note'])
                ->withQueryString();
        } else {
            $data['entries'] = ReferenceEntry::forKind($kind);
        }

        return view('site.toolref.reference.'.$slug, $data);
    }

    public function drug(string $slug)
    {
        $drug = Drug::active()->where('slug', $slug)->firstOrFail();
        $interactions = DrugInteraction::active()
            ->where(fn ($q) => $q->where('drug_a_id', $drug->id)->orWhere('drug_b_id', $drug->id))
            ->with(['drugA:id,generic_name,slug,is_active', 'drugB:id,generic_name,slug,is_active'])
            ->get()
            ->sortBy(fn ($i) => array_search($i->severity, array_keys(DrugInteraction::SEVERITIES), true));

        return view('site.toolref.reference.drug', compact('drug', 'interactions'));
    }

    protected function drugs(Request $request, array $data)
    {
        $q = $this->term($request);
        $data['q'] = $q;
        $data['drugs'] = Drug::active()
            ->when($q !== '', fn ($w) => $w->where(fn ($s) => $s
                ->where('generic_name', 'like', "%{$this->like($q)}%")
                ->orWhere('brand_examples', 'like', "%{$this->like($q)}%")
                ->orWhere('drug_class', 'like', "%{$this->like($q)}%")))
            ->orderBy('generic_name')
            ->paginate(30, ['id', 'generic_name', 'slug', 'drug_class', 'brand_examples', 'uses'])
            ->withQueryString();

        return view('site.toolref.reference.drugs', $data);
    }

    protected function interactions(Request $request, array $data)
    {
        $request->validate(['drugs' => 'nullable|array|max:12', 'drugs.*' => 'integer']);

        $all = Drug::pickList();
        $picked = $all->whereIn('id', array_map('intval', (array) $request->input('drugs', [])))->pluck('id')->all();

        $found = collect();
        if (count($picked) >= 2) {
            $found = DrugInteraction::active()
                ->whereIn('drug_a_id', $picked)->whereIn('drug_b_id', $picked)
                ->with(['drugA:id,generic_name,slug', 'drugB:id,generic_name,slug'])
                ->get()
                ->sortBy(fn ($i) => array_search($i->severity, array_keys(DrugInteraction::SEVERITIES), true))
                ->values();
        }

        return view('site.toolref.reference.drug-interactions', $data + ['drugs' => $all, 'picked' => $picked, 'found' => $found]);
    }

    protected function term(Request $request): string
    {
        return mb_substr(trim((string) $request->query('q', '')), 0, 80);
    }

    protected function like(string $q): string
    {
        return addcslashes($q, '%_\\');
    }

    /** [url, lastmod or null, priority] rows for sitemap.xml, same shape as PageController::sitemap. */
    public static function sitemapUrls(): array
    {
        $urls = [[route('tools.reference'), null, '0.6'], [route('tools.clinical'), null, '0.6']];
        foreach (array_keys(self::PAGES) as $slug) {
            $urls[] = [route('tools.reference.show', $slug), null, '0.5'];
        }
        foreach (array_keys(ClinicalToolController::PAGES) as $slug) {
            $urls[] = [route('tools.clinical.show', $slug), null, '0.5'];
        }
        foreach (Drug::active()->get(['slug', 'updated_at']) as $d) {
            $urls[] = [route('tools.reference.drug', $d->slug), $d->updated_at, '0.4'];
        }
        foreach (OsceChecklist::active()->get(['slug', 'updated_at']) as $c) {
            $urls[] = [route('tools.clinical.osce', $c->slug), $c->updated_at, '0.4'];
        }
        foreach (EducationLeaflet::active()->get(['slug', 'updated_at']) as $l) {
            $urls[] = [route('tools.clinical.leaflet', $l->slug), $l->updated_at, '0.4'];
        }

        return $urls;
    }
}
