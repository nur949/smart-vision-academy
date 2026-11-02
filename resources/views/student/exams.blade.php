@extends('layouts.student')
@section('title', __('Exams and results'))

@section('dash')
<div class="dash-head"><h1>{{ __('Exams and results') }}</h1><a href="{{ route('exams.index') }}" class="btn btn-outline">{{ __('Free model tests') }}</a></div>

@if ($available->isNotEmpty())
    <div class="panel">
        <div class="panel-head"><h2>{{ __('Exams for your courses') }}</h2></div>
        <div class="test-grid" style="grid-template-columns:repeat(auto-fill,minmax(min(240px, 100%),1fr))">@foreach ($available as $x)@include('site.partials.test-card', ['exam' => $x, 'light' => true])@endforeach</div>
    </div>
@endif

<div class="panel">
    <div class="panel-head"><h2>{{ __('My attempts') }}</h2></div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>{{ __('Exam') }}</th><th>{{ __('Date') }}</th><th>{{ __('Marks') }}</th><th>%</th><th>{{ __('Result') }}</th><th>{{ __('Correct / wrong') }}</th><th>{{ __('Merit') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($attempts as $a)
                <tr>
                    <td><strong style="color:var(--ink)">{{ $a->exam?->title }}</strong><div class="small muted"><code>{{ $a->attempt_code }}</code></div></td>
                    <td class="small">{{ local_date($a->submitted_at ?? $a->started_at, 'd M Y, h:i A') }}</td>
                    <td>@if ($a->status === 'in_progress')<span class="tag tag-orange">{{ __('In progress') }}</span>@elseif ($a->resultVisible())<strong>{{ num((float) $a->final_marks) }}</strong>/{{ num((float) $a->total_marks) }}@else<span class="tag">{{ __('Pending') }}</span>@endif</td>
                    <td>{{ $a->resultVisible() ? num((float) $a->percentage).'%' : '-' }}</td>
                    <td>@if ($a->resultVisible() && $a->passed !== null)<span class="tag {{ $a->passed ? 'tag-green' : 'tag-red' }}">{{ $a->passed ? __('Pass') : __('Fail') }}</span>@else - @endif</td>
                    <td class="small">{{ $a->resultVisible() ? num($a->correct).' / '.num($a->wrong) : '-' }}</td>
                    <td>{{ $a->resultVisible() && $a->merit_position ? '#'.num($a->merit_position) : '-' }}</td>
                    <td><a href="{{ $a->status === 'in_progress' ? route('exams.take', $a->token) : route('exams.result', $a->attempt_code) }}" class="link-arrow">{{ $a->status === 'in_progress' ? __('Continue') : __('View') }} {!! icon('arrow-right') !!}</a>@if ($a->resultVisible() && Route::has('student.exampro.analytics'))<a href="{{ route('student.exampro.analytics', $a) }}" class="link-arrow d-block small">{{ __('Analytics') }}</a>@endif</td>
                </tr>
            @empty
                <tr><td colspan="8" class="center muted" style="padding:2rem">{{ __('No attempts yet.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $attempts->links() }}
</div>
@endsection
