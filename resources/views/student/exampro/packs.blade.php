@extends('layouts.student')
@section('title', __('My test packs'))
@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-exampro.css') }}?v={{ filemtime(public_path('assets/site/mod-exampro.css')) }}">@endpush

@section('dash')
<div class="dash-head"><h1>{{ __('My test packs') }}</h1><a href="{{ route('exampro.hub') }}" class="btn btn-outline">{{ __('Exam System') }}</a></div>

@php $current = $subscriptions->first(fn ($s) => $s->isCurrent()); @endphp
<div class="panel">
    <div class="panel-head"><h2>{{ __('Monthly subscription') }}</h2>@unless ($current)<a href="{{ route('exampro.subscribe') }}" class="btn btn-primary btn-sm">{{ __('Subscribe') }}</a>@endunless</div>
    @if ($current)
        <p>{{ __('Active until :date. Every paid test is open for you.', ['date' => local_date($current->ends_at, 'd M Y, h:i A')]) }} <a href="{{ route('exampro.subscribe') }}">{{ __('Renew') }}</a></p>
    @elseif ($subscriptions->isNotEmpty())
        <p class="muted">{{ __('Your last subscription ended on :date.', ['date' => local_date($subscriptions->first()->ends_at, 'd M Y')]) }}</p>
    @else
        <p class="muted">{{ __('No subscription yet. One monthly payment opens every paid test.') }}</p>
    @endif
</div>

<div class="panel">
    <div class="panel-head"><h2>{{ __('Test packs') }}</h2></div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>{{ __('Pack') }}</th><th class="num">{{ __('Tests') }}</th><th>{{ __('Bought') }}</th><th>{{ __('Access until') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($packs as $p)
                @php $live = ! $p->expires_at || $p->expires_at->isFuture(); @endphp
                <tr>
                    <td><strong style="color:var(--ink)">{{ $p->pack?->displayTitle() ?? __('Test pack') }}</strong><div class="small muted"><code>{{ $p->purchase_no }}</code></div></td>
                    <td class="num">{{ num($p->pack?->exams_count ?? 0) }}</td>
                    <td class="small">{{ local_date($p->paid_at, 'd M Y') }}</td>
                    <td><span class="tag {{ $live ? 'tag-green' : 'tag-red' }}">{{ $p->expires_at ? local_date($p->expires_at, 'd M Y') : __('No end date') }}</span></td>
                    <td>@if ($p->pack)<a href="{{ route('exampro.pack', $p->pack->slug) }}" class="link-arrow">{{ $live ? __('Open tests') : __('Buy again') }} {!! icon('arrow-right') !!}</a>@endif</td>
                </tr>
            @empty
                <tr><td colspan="5" class="center muted" style="padding:2rem">{{ __('You have not bought a test pack yet.') }} <a href="{{ route('exampro.hub') }}#paid">{{ __('See packs') }}</a></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

@if ($pending->isNotEmpty())
    <div class="panel">
        <div class="panel-head"><h2>{{ __('Payments in progress') }}</h2></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>{{ __('Item') }}</th><th class="num">{{ __('Amount') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
                <tbody>
                @foreach ($pending as $p)
                    <tr>
                        <td>{{ $p->itemLabel() }}<div class="small muted"><code>{{ $p->purchase_no }}</code> · {{ local_date($p->created_at, 'd M Y, h:i A') }}</div></td>
                        <td class="num">{{ money($p->amount) }}</td>
                        <td>
                            @if ($p->status === 'failed')
                                <span class="tag tag-red">{{ __('Not verified') }}</span>@if ($p->admin_note)<div class="small muted">{{ $p->admin_note }}</div>@endif
                            @elseif ($p->isOnline())
                                <span class="tag tag-orange">{{ __('Not paid yet') }}</span>
                            @else
                                <span class="tag tag-orange">{{ __('Verifying') }}</span>
                            @endif
                        </td>
                        <td>@if ($p->status === 'pending' && $p->isOnline())<a href="{{ route('exampro.pay', $p) }}" class="link-arrow">{{ __('Pay now') }} {!! icon('arrow-right') !!}</a>@endif</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

<div class="panel">
    <div class="panel-head"><h2>{{ __('Scholarships') }}</h2><a href="{{ route('exampro.scholarship') }}" class="btn btn-outline btn-sm">{{ __('Scholarship test') }}</a></div>
    @forelse ($awards as $aw)
        <div class="ep-award ep-award-row">
            <div><b>{{ num($aw->percent) }}%</b> {{ __('off the course fee') }} <code>{{ $aw->code }}</code></div>
            <small class="muted">
                {{ $aw->exam?->title }} · {{ __('Score :s%', ['s' => num((float) $aw->score_percentage)]) }} ·
                @if ($aw->used_at){{ __('Used on :d', ['d' => local_date($aw->used_at, 'd M Y')]) }}@elseif ($aw->isUsable()){{ __('Valid until :d', ['d' => local_date($aw->expires_at, 'd M Y')]) }}@if ($aw->course) · {{ __('for :c', ['c' => $aw->course->title]) }}@endif @else{{ __('Expired') }}@endif
            </small>
        </div>
    @empty
        <p class="muted">{{ __('Sit the free scholarship test before admission to earn a fee waiver.') }}</p>
    @endforelse
</div>
@endsection
