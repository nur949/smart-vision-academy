<article class="ct-event ct-st-{{ $event->status }}">
    <div class="ct-event-date">
        <b>{{ local_date($event->exam_date, 'd') }}</b>
        <small>{{ local_date($event->exam_date, 'M Y') }}</small>
    </div>
    <div class="ct-event-main">
        <div class="ct-meta">
            <span class="tg">{{ __($event->authorityLabel()) }}</span>
            <span class="ct-status">{{ __($event->statusLabel()) }}</span>
        </div>
        <h3>{{ $event->title }}</h3>
        <ul class="ct-event-facts">
            <li>{!! icon('calendar') !!} {{ __('Exam') }}: {{ local_date($event->exam_date, 'd M Y') }}@if ($event->endDate()->ne($event->exam_date)) {{ __('to') }} {{ local_date($event->endDate(), 'd M Y') }}@endif</li>
            @if ($event->application_deadline)<li>{!! icon('clock') !!} {{ __('Apply by') }}: {{ local_date($event->application_deadline, 'd M Y') }}</li>@endif
        </ul>
        @if ($event->notes)<p class="muted small">{{ $event->notes }}</p>@endif
        <div class="ct-event-act">
            <a href="{{ $event->googleCalendarUrl() }}" class="btn btn-outline btn-sm" target="_blank" rel="noopener">{!! icon('calendar') !!} {{ __('Add to Google Calendar') }}</a>
            <a href="{{ route('examcal.ics', $event) }}" class="btn btn-outline btn-sm" rel="nofollow">{!! icon('download') !!} {{ __('Download .ics') }}</a>
            @if ($event->circular_url)<a href="{{ $event->circular_url }}" class="btn btn-outline btn-sm" target="_blank" rel="noopener nofollow">{!! icon('external') !!} {{ __('Official circular') }}</a>@endif
        </div>
    </div>
</article>
