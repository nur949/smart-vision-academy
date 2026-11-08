@extends('layouts.student')
@section('title', __('My OSCE results'))
@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-osce.css') }}?v={{ filemtime(public_path('assets/site/mod-osce.css')) }}">@endpush

@section('dash')
<div class="dash-head"><h1>{{ __('My OSCE results') }}</h1><a href="{{ route('osce.index') }}" class="btn btn-outline">{{ __('OSCE circuits') }}</a></div>

<div class="panel">
    <div class="table-wrap">
        <table class="table os-table">
            <thead><tr><th>{{ __('Circuit') }}</th><th>{{ __('Mode') }}</th><th>{{ __('Date') }}</th><th class="num">{{ __('Stations passed') }}</th><th class="num">{{ __('Score') }}</th><th>{{ __('Result') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($attempts as $a)
                <tr>
                    <td><strong>{{ $a->exam?->title ?? __('Removed circuit') }}</strong><div class="small muted"><code>{{ $a->code }}</code></div></td>
                    <td>{{ $a->mode === 'examined' ? __('Examined') : __('Practice') }}@if ($a->examiner)<div class="small muted">{{ $a->examiner->name }}</div>@endif</td>
                    <td class="small">{{ local_date($a->started_at, 'd M Y, h:i A') }}</td>
                    @if ($a->status === 'completed')
                        <td class="num">{{ num($a->stations_passed) }}</td>
                        <td class="num">{{ num((float) $a->score) }}/{{ num((float) $a->total) }} · {{ num((float) $a->percentage) }}%</td>
                        <td><span class="{{ $a->passed ? 'os-pass' : 'os-fail' }}">{{ $a->passed ? __('Pass') : __('Not yet') }}</span></td>
                        <td><a href="{{ route('student.osce.result', $a->code) }}" class="link-arrow">{{ __('Details') }} {!! icon('arrow-right') !!}</a></td>
                    @else
                        <td class="num">-</td><td class="num">-</td><td><span class="muted">{{ __('In progress') }}</span></td>
                        <td><a href="{{ route('osce.run', $a->code) }}" class="link-arrow">{{ __('Resume') }} {!! icon('arrow-right') !!}</a></td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="7" class="muted os-empty">{{ __('No OSCE attempt yet.') }} <a href="{{ route('osce.index') }}">{{ __('Start a practice circuit') }}</a></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $attempts->links() }}
</div>
@endsection
