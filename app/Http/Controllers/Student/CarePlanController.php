<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Site\ClinicalToolController;
use App\Models\CarePlan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** My care plans: plans saved from the care plan builder, owned by the student. */
class CarePlanController extends Controller
{
    private const LIMIT = 200;

    public function index(Request $request)
    {
        $plans = CarePlan::where('user_id', $request->user()->id)
            ->latest('updated_at')
            ->paginate(15, ['id', 'title', 'patient_summary', 'diagnosis', 'updated_at']);

        return view('student.toolref.careplans', compact('plans'));
    }

    public function create()
    {
        return view('student.toolref.careplan-form', ['plan' => new CarePlan, 'library' => ClinicalToolController::diagnosisLibrary()]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        if (CarePlan::where('user_id', $user->id)->count() >= self::LIMIT) {
            return back()->withInput()->with('error', __('You have reached the limit of :n saved care plans. Delete an old plan first.', ['n' => num(self::LIMIT)]));
        }

        $plan = CarePlan::create($this->validated($request) + ['user_id' => $user->id]);

        return redirect()->route('student.careplans.edit', $plan)->with('success', __('Care plan saved.'));
    }

    public function edit(Request $request, int $plan)
    {
        return view('student.toolref.careplan-form', ['plan' => $this->owned($request, $plan), 'library' => ClinicalToolController::diagnosisLibrary()]);
    }

    public function update(Request $request, int $plan)
    {
        $this->owned($request, $plan)->update($this->validated($request));

        return redirect()->route('student.careplans.edit', $plan)->with('success', __('Care plan updated.'));
    }

    public function destroy(Request $request, int $plan)
    {
        $this->owned($request, $plan)->delete();

        return redirect()->route('student.careplans.index')->with('success', __('Care plan deleted.'));
    }

    protected function owned(Request $request, int $id): CarePlan
    {
        return CarePlan::where('user_id', $request->user()->id)->findOrFail($id);
    }

    protected function validated(Request $request): array
    {
        $text = 'nullable|string|max:5000';

        return $request->validate([
            'title' => 'required|string|max:200',
            'patient_summary' => 'nullable|string|max:255',
            'diagnosis_entry_id' => ['nullable', 'integer', Rule::exists('reference_entries', 'id')->where('kind', 'diagnosis')],
            'assessment' => $text,
            'diagnosis' => $text,
            'goals' => $text,
            'interventions' => $text,
            'rationale' => $text,
            'evaluation' => $text,
        ]);
    }
}
