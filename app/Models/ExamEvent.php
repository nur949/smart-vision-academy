<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ExamEvent extends Model
{
    use HasActive;

    protected $guarded = ['id'];

    protected $casts = [
        'exam_date' => 'date',
        'exam_end_date' => 'date',
        'application_deadline' => 'date',
        'is_active' => 'boolean',
    ];

    public const AUTHORITIES = [
        'bnmc' => 'BNMC',
        'bpsc' => 'BPSC',
        'dgnm' => 'DGNM',
        'ngo' => 'NGO',
        'university' => 'University',
        'other' => 'Other',
    ];

    public const STATUSES = [
        'upcoming' => 'Upcoming',
        'postponed' => 'Postponed',
        'done' => 'Done',
    ];

    public function scopeVisible(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    /** Events whose exam days, or application deadline, fall inside [$from, $to]. */
    public function scopeTouching(Builder $q, Carbon $from, Carbon $to): Builder
    {
        $a = $from->toDateString();
        $b = $to->toDateString();

        return $q->where(function ($w) use ($a, $b) {
            $w->where(fn ($r) => $r->where('exam_date', '<=', $b)->whereRaw('COALESCE(exam_end_date, exam_date) >= ?', [$a]))
                ->orWhereBetween('application_deadline', [$a, $b]);
        });
    }

    public function endDate(): Carbon
    {
        return $this->exam_end_date && $this->exam_end_date->gte($this->exam_date) ? $this->exam_end_date : $this->exam_date;
    }

    public function authorityLabel(): string
    {
        return self::AUTHORITIES[$this->authority] ?? $this->authority;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function googleCalendarUrl(): string
    {
        return 'https://calendar.google.com/calendar/render?'.http_build_query([
            'action' => 'TEMPLATE',
            'text' => $this->title,
            'dates' => $this->exam_date->format('Ymd').'/'.$this->endDate()->copy()->addDay()->format('Ymd'),
            'details' => trim($this->authorityLabel().'. '.($this->notes ?? '').($this->circular_url ? "\n".$this->circular_url : '')),
            'ctz' => 'Asia/Dhaka',
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public function toIcs(): string
    {
        $esc = fn (?string $s) => str_replace(["\\", ';', ',', "\r\n", "\n"], ['\\\\', '\;', '\,', '\n', '\n'], (string) $s);
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//'.$esc(setting('site_name', 'Smart Vision Academy')).'//Exam calendar//EN',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:exam-event-'.$this->id.'@'.parse_url(config('app.url'), PHP_URL_HOST),
            'DTSTAMP:'.now('UTC')->format('Ymd\THis\Z'),
            'DTSTART;VALUE=DATE:'.$this->exam_date->format('Ymd'),
            'DTEND;VALUE=DATE:'.$this->endDate()->copy()->addDay()->format('Ymd'),
            'SUMMARY:'.$esc($this->title),
            'DESCRIPTION:'.$esc(trim($this->authorityLabel().'. '.($this->notes ?? ''))),
        ];
        if ($this->circular_url) {
            $lines[] = 'URL:'.$this->circular_url;
        }
        if ($this->status === 'postponed') {
            $lines[] = 'STATUS:TENTATIVE';
        }
        $lines[] = 'END:VEVENT';
        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", array_map([self::class, 'fold'], $lines))."\r\n";
    }

    /** RFC 5545 folds lines at 75 octets; split on character boundaries so Bangla text stays valid UTF-8. */
    protected static function fold(string $line): string
    {
        $out = '';
        $len = 0;
        foreach (mb_str_split($line) as $ch) {
            $bytes = strlen($ch);
            if ($len + $bytes > 74) {
                $out .= "\r\n ";
                $len = 1;
            }
            $out .= $ch;
            $len += $bytes;
        }

        return $out;
    }

    public static function adminRules(Request $request): array
    {
        return [
            'exam_end_date' => 'nullable|date|after_or_equal:exam_date',
            'circular_url' => 'nullable|url:http,https|max:500',
        ];
    }
}
