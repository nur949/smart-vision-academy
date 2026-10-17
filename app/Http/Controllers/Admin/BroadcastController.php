<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Batch;
use App\Models\Course;
use App\Models\User;
use App\Notifications\StudentNotice;
use App\Services\Sms;
use Illuminate\Http\Request;

/**
 * Send one message to a group of students: in the website bell (and email
 * when enabled) and, when an SMS gateway is set up, by SMS.
 */
class BroadcastController extends Controller
{
    public function form(Request $request)
    {
        return view('admin.broadcast', [
            'courses' => Course::forStaff($request->user())->orderBy('title')->pluck('title', 'id'),
            'batches' => Batch::with('course:id,title')->orderByDesc('id')->limit(200)->get(),
            'smsReady' => Sms::enabled(),
        ]);
    }

    public function send(Request $request)
    {
        $data = $request->validate([
            'audience' => 'required|in:all,course,batch',
            'course_id' => 'required_if:audience,course|nullable|integer',
            'batch_id' => 'required_if:audience,batch|nullable|integer',
            'title' => 'required|string|max:120',
            'message' => 'required|string|max:1000',
            'url' => 'nullable|url|max:255',
            'sms' => 'nullable|boolean',
        ]);

        $students = User::query()->where('role', 'student')->where('status', 'active');
        if ($data['audience'] === 'course') {
            abort_unless(Course::forStaff($request->user())->whereKey($data['course_id'])->exists(), 403);
            $students->whereHas('enrollments', fn ($e) => $e->where('course_id', $data['course_id'])->whereIn('status', ['approved', 'completed']));
        } elseif ($data['audience'] === 'batch') {
            $students->whereHas('enrollments', fn ($e) => $e->where('batch_id', $data['batch_id'])->whereIn('status', ['approved', 'completed']));
        }

        $title = clean_dashes($data['title']);
        $body = clean_dashes($data['message']);
        $sms = $request->boolean('sms') && Sms::enabled();
        $sent = $texted = 0;
        $students->chunkById(200, function ($chunk) use ($title, $body, $data, $sms, &$sent, &$texted) {
            foreach ($chunk as $u) {
                $u->notify(new StudentNotice($title, $body, $data['url'] ?? null, 'info'));
                $sent++;
                if ($sms && $u->phone && Sms::send($u->phone, $title.': '.$body)) {
                    $texted++;
                }
            }
        });

        ActivityLog::record('broadcast.send', null, "Sent \"{$title}\" to {$sent} students".($sms ? ", {$texted} by SMS" : ''));
        return redirect()->route('admin.broadcast')->with('success', "Sent to {$sent} students".($sms ? " ({$texted} by SMS)." : '.'));
    }
}
