<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Question;
use Illuminate\Support\Str;

/** Quick action from the explanation review queue in the question list. */
class QuestionReviewController extends Controller
{
    public function markReviewed(Question $question)
    {
        $question->forceFill(['explanation_reviewed' => true])->save();
        ActivityLog::record('question.reviewed', $question, 'Marked explanation reviewed: '.Str::limit($question->question, 80));

        return back()->with('success', "Question #{$question->id} marked reviewed.");
    }
}
