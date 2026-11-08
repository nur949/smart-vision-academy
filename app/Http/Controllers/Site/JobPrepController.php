<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\QbInstitution;
use App\Services\JobBank;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/** Job Assistant: one page for recruitment exam preparation built on the job papers of the question bank. */
class JobPrepController extends Controller
{
    public function index(Request $request)
    {
        $hub = JobBank::hub();
        $user = $request->user();

        return view('site.jobprep.index', $hub + [
            'paperProgress' => JobBank::paperProgress($user, $hub['latest']),
            'subjectProgress' => JobBank::subjectProgress($user, $hub['subjects']),
            'canBuild' => Route::has('student.eqb.index'),
        ]);
    }

    /** Where one recruiting body's past questions came from: subjects, their share, topics and years. */
    public function analysis(Request $request, string $slug)
    {
        $institution = QbInstitution::active()->where('slug', $slug)->firstOrFail();
        $data = JobBank::analysis($institution);
        abort_unless($data, 404);

        return view('site.jobprep.analysis', $data + [
            'institution' => $institution,
            'paperProgress' => JobBank::paperProgress($request->user(), $data['papers']),
            'canBuild' => Route::has('student.eqb.index'),
        ]);
    }
}
