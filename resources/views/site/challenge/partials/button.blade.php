{{--
    "Challenge a friend" button for a question-bank paper or a subject.
    @include('site.challenge.partials.button', ['paper' => $paper])
    @include('site.challenge.partials.button', ['subject' => $subject, 'topic' => $topic ?? null])
    Optional: 'class' (button classes, default 'tbtn tbtn-ghostdark'), 'label'.
    Renders nothing when challenges are off, for staff, or with fewer than 5 usable MCQs.
--}}
@php
    $chUser = auth()->user();
    $chPaper = isset($paper) && $paper instanceof \App\Models\Paper ? $paper : null;
    $chSubjectId = $chPaper ? null : (isset($subject) ? (int) ($subject instanceof \App\Models\Subject ? $subject->id : $subject) : null);
    $chTopic = $chPaper ? null : (isset($topic) && filled($topic) ? (string) $topic : null);
    $chShow = Route::has('challenge.create') && \App\Services\Challenges::enabled() && ! $chUser?->isStaff()
        && ($chPaper || $chSubjectId)
        && ! ($chPaper && $chPaper->accessError($chUser) === 'course')
        && ($chPaper ? \App\Services\Challenges::paperPoolSize($chPaper) : \App\Services\Challenges::subjectPoolSize($chSubjectId, $chTopic)) >= \App\Services\Challenges::MIN_QUESTIONS;
@endphp
@if ($chShow)
    <a href="{{ route('challenge.create', $chPaper ? ['paper' => $chPaper->slug] : array_filter(['subject' => $chSubjectId, 'topic' => $chTopic])) }}" class="{{ $class ?? 'tbtn tbtn-ghostdark' }}" rel="nofollow">{!! icon('trophy') !!} <span>{{ $label ?? __('Challenge a friend') }}</span></a>
@endif
