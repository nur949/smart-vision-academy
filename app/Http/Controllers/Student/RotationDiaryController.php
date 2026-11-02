<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\RotationDiaryEntry;
use Illuminate\Http\Request;

/** Clinical rotation diary: dated ward entries, private to the student who wrote them. */
class RotationDiaryController extends Controller
{
    private const LIMIT = 1000;

    public function index(Request $request)
    {
        $userId = $request->user()->id;
        $entries = RotationDiaryEntry::where('user_id', $userId)
            ->orderByDesc('entry_date')->orderByDesc('id')
            ->paginate(20);
        $totals = RotationDiaryEntry::where('user_id', $userId)
            ->selectRaw('count(*) as days, count(distinct ward) as wards')
            ->first();

        return view('student.toolref.diary', ['entries' => $entries, 'totals' => $totals, 'entry' => new RotationDiaryEntry(['entry_date' => now('Asia/Dhaka')->toDateString()])]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        if (RotationDiaryEntry::where('user_id', $user->id)->count() >= self::LIMIT) {
            return back()->withInput()->with('error', __('Your diary is full. Delete old entries to add new ones.'));
        }

        RotationDiaryEntry::create($this->validated($request) + ['user_id' => $user->id]);

        return redirect()->route('student.diary.index')->with('success', __('Diary entry saved.'));
    }

    public function edit(Request $request, int $entry)
    {
        return view('student.toolref.diary-edit', ['entry' => $this->owned($request, $entry)]);
    }

    public function update(Request $request, int $entry)
    {
        $this->owned($request, $entry)->update($this->validated($request));

        return redirect()->route('student.diary.index')->with('success', __('Diary entry updated.'));
    }

    public function destroy(Request $request, int $entry)
    {
        $this->owned($request, $entry)->delete();

        return redirect()->route('student.diary.index')->with('success', __('Diary entry deleted.'));
    }

    protected function owned(Request $request, int $id): RotationDiaryEntry
    {
        return RotationDiaryEntry::where('user_id', $request->user()->id)->findOrFail($id);
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'entry_date' => 'required|date|after:2000-01-01|before_or_equal:'.now('Asia/Dhaka')->addDay()->toDateString(),
            'hospital' => 'nullable|string|max:160',
            'ward' => 'nullable|string|max:120',
            'shift' => 'nullable|in:'.implode(',', array_keys(RotationDiaryEntry::SHIFTS)),
            'activities' => 'required|string|max:5000',
            'skills' => 'nullable|string|max:3000',
            'reflection' => 'nullable|string|max:5000',
            'supervisor' => 'nullable|string|max:120',
        ]);
    }
}
