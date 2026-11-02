{{-- Teacher announcements for this course or batch. Expects $announcements (CourseAnnouncement::forEnrollment). --}}
@if ($announcements->isNotEmpty())
    <section class="lc-block" id="announcements">
        <div class="lc-block-head"><h2>{{ __('From your teacher') }}</h2></div>
        @foreach ($announcements as $a)
            <div class="lc-notice">
                <small>{{ $a->author?->name ?? setting('site_name') }} · {{ local_date($a->published_at, 'd M Y, h:i A') }}</small>
                <strong>{{ $a->title }}</strong>
                <p style="white-space:pre-line">{{ $a->body }}</p>
            </div>
        @endforeach
    </section>
@endif
