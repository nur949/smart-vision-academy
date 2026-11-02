<?php

namespace App\Http\Controllers\Community;

use App\Http\Controllers\Controller;
use App\Models\Alumnus;
use App\Support\Uploader;
use Illuminate\Http\Request;

/** "Where our students are now": admin-approved alumni, grouped by country and city. */
class AlumniController extends Controller
{
    public function index(Request $request)
    {
        $country = $request->string('country')->trim()->limit(100, '')->value() ?: null;
        $institution = $request->string('institution')->trim()->limit(200, '')->value() ?: null;
        $year = $request->integer('year') ?: null;

        $alumni = Alumnus::active()
            ->when($country, fn ($q) => $q->where('country', $country))
            ->when($institution, fn ($q) => $q->where('institution', $institution))
            ->when($year, fn ($q) => $q->where('passing_year', $year))
            ->orderBy('sort_order')->orderByDesc('passing_year')->orderBy('name')
            ->paginate(24)->withQueryString();

        return view('site.community.alumni.index', [
            'alumni' => $alumni, 'overview' => $this->overview(),
            'country' => $country, 'institution' => $institution, 'year' => $year,
            'filtered' => $country || $institution || $year,
        ]);
    }

    public function submit(Request $request)
    {
        abort_unless((string) setting('alumni_submissions', '1') === '1', 404);
        if ($request->filled('website')) {
            return back()->with('success', __('Thank you. We will check your details and publish them soon.'));
        }
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => ['required', 'string', 'max:20', 'regex:/^(\+?88)?01[3-9]\d{8}$/'],
            'batch_label' => 'nullable|string|max:80',
            'passing_year' => 'nullable|integer|min:1990|max:'.(now()->year + 1),
            'exam_passed' => 'nullable|string|max:160',
            'current_position' => 'required|string|max:160',
            'institution' => 'required|string|max:200',
            'city' => 'nullable|string|max:100',
            'country' => 'required|string|max:100',
            'quote' => 'nullable|string|max:400',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072|dimensions:max_width=6000,max_height=6000',
            'consent' => 'accepted',
        ]);

        $text = fn (?string $v) => $v === null ? null : (trim(clean_dashes(strip_tags($v))) ?: null);
        Alumnus::create([
            'user_id' => $request->user()?->id,
            'name' => $text($data['name']),
            'phone' => preg_replace('/\D/', '', $data['phone']),
            'batch_label' => $text($data['batch_label'] ?? null),
            'passing_year' => $data['passing_year'] ?? null,
            'exam_passed' => $text($data['exam_passed'] ?? null),
            'current_position' => $text($data['current_position']),
            'institution' => $text($data['institution']),
            'city' => $text($data['city'] ?? null),
            'country' => $text($data['country']),
            'quote' => $text($data['quote'] ?? null),
            'photo' => $request->hasFile('photo') ? Uploader::store($request->file('photo'), 'alumni') : null,
            'source' => 'self',
            'consent' => true,
            'is_active' => false,
        ]);

        return redirect()->to(route('alumni.index').'#add')->with('success', __('Thank you. We will check your details and publish them soon.'));
    }

    /** Country and city counts plus filter options, rebuilt when an alumni record changes. */
    protected function overview(): array
    {
        return cache()->remember('alumni.overview', 3600, function () {
            $rows = Alumnus::active()->get(['country', 'city', 'institution', 'passing_year']);
            $countries = $rows->groupBy(fn ($a) => trim($a->country) ?: 'Bangladesh')
                ->map(fn ($g, $name) => [
                    'name' => $name,
                    'count' => $g->count(),
                    'abroad' => strcasecmp($name, 'Bangladesh') !== 0,
                    'cities' => $g->groupBy(fn ($a) => trim((string) $a->city) ?: '')->filter(fn ($c, $k) => $k !== '')
                        ->map->count()->sortDesc()->take(8)->all(),
                ])->sortByDesc('count')->values()->all();

            return [
                'total' => $rows->count(),
                'abroad' => $rows->filter(fn ($a) => strcasecmp(trim($a->country), 'Bangladesh') !== 0)->count(),
                'countries' => $countries,
                'institutions' => $rows->pluck('institution')->filter()->unique()->sort()->values()->all(),
                'years' => $rows->pluck('passing_year')->filter()->unique()->sortDesc()->values()->all(),
            ];
        });
    }
}
