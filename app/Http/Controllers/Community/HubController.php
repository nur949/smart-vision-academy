<?php

namespace App\Http\Controllers\Community;

use App\Http\Controllers\Controller;
use App\Models\Alumnus;
use App\Models\ForumQuestion;
use App\Models\Webinar;
use App\Support\BatchGroups;
use Illuminate\Http\Request;

class HubController extends Controller
{
    public function index(Request $request)
    {
        $stats = cache()->remember('community.hub', 600, fn () => [
            'questions' => ForumQuestion::visible()->count(),
            'answered' => ForumQuestion::visible()->where('answers_count', '>', 0)->count(),
            'alumni' => Alumnus::active()->count(),
            'countries' => Alumnus::active()->distinct()->count('country'),
        ]);
        $recent = ForumQuestion::visible()->with('subject:id,name,name_bn')->orderByDesc('last_activity_at')->limit(5)
            ->get(['id', 'title', 'slug', 'subject_id', 'answers_count', 'votes_count', 'accepted_answer_id']);
        $nextWebinar = Webinar::active()->upcoming()->get()->reject->isPast()->first();

        $groups = [];
        if ($user = $request->user()) {
            foreach ($user->activeEnrollments()->with(['course', 'batch'])->get() as $enrollment) {
                if ($links = BatchGroups::for($enrollment)) {
                    $groups[] = ['title' => $enrollment->course?->title, 'batch' => $enrollment->batch?->name, 'links' => $links];
                }
            }
        }

        return view('site.community.index', compact('stats', 'recent', 'nextWebinar', 'groups'));
    }
}
