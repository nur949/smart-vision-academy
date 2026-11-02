<?php

namespace App\Http\Controllers\Site\Content;

use App\Http\Controllers\Controller;
use App\Models\ExamEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ExamCalendarController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'month' => ['nullable', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'authority' => 'nullable|string|max:20',
        ]);
        $authority = isset(ExamEvent::AUTHORITIES[$data['authority'] ?? '']) ? $data['authority'] : null;
        $month = isset($data['month']) ? Carbon::createFromFormat('Y-m-d', $data['month'].'-01', 'Asia/Dhaka')->startOfDay() : now('Asia/Dhaka')->startOfMonth();

        $gridStart = $month->copy()->startOfWeek(Carbon::SATURDAY);
        $gridEnd = $month->copy()->endOfMonth()->endOfWeek(Carbon::FRIDAY);

        $base = ExamEvent::visible()->when($authority, fn ($q) => $q->where('authority', $authority));

        $monthEvents = (clone $base)->touching($gridStart, $gridEnd)->orderBy('exam_date')->get();

        $days = [];
        for ($d = $gridStart->copy(); $d->lte($gridEnd); $d->addDay()) {
            $key = $d->toDateString();
            $days[$key] = [
                'date' => $d->copy(),
                'in_month' => $d->month === $month->month,
                'today' => $d->isSameDay(now('Asia/Dhaka')),
                'exams' => $monthEvents->filter(fn ($e) => $key >= $e->exam_date->toDateString() && $key <= $e->endDate()->toDateString())->values(),
                'deadlines' => $monthEvents->filter(fn ($e) => $e->application_deadline?->toDateString() === $key)->values(),
            ];
        }

        $list = (clone $base)
            ->whereRaw('COALESCE(exam_end_date, exam_date) >= ?', [now('Asia/Dhaka')->subDays(30)->toDateString()])
            ->orderBy('exam_date')
            ->limit(100)
            ->get();

        return view('site.content.exam-calendar.index', [
            'month' => $month,
            'days' => $days,
            'list' => $list,
            'authority' => $authority,
            'prev' => $month->copy()->subMonth()->format('Y-m'),
            'next' => $month->copy()->addMonth()->format('Y-m'),
        ]);
    }

    public function ics(ExamEvent $event)
    {
        abort_unless($event->is_active, 404);

        return response($event->toIcs(), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="exam-'.$event->id.'.ics"',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
