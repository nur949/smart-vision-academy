@extends('layouts.site')
@section('title', __('My progress'))
@section('content')
<section class="pub-banner qb-banner"><div class="container"><nav class="tl-crumbs light"><a href="{{ route('qb.hub') }}">{{ __('Question Bank') }}</a>{!! icon('chevron-right') !!}<span>{{ __('My progress') }}</span></nav><h1>{{ __('My progress') }}</h1></div></section>
<section class="tl-body qb-body qb-progress"><div class="container">
<div class="lc-stats">
<div><small>{{ __('Reading completion') }}</small><strong>{{ num($stats['reading']) }}%</strong><em>{{ num($stats['read']) }} / {{ num($stats['total']) }}</em></div>
<div><small>{{ __('Answer accuracy') }}</small><strong>{{ $stats['accuracy'] !== null ? num($stats['accuracy']).'%' : '-' }}</strong><em>{{ num($stats['answered']) }} {{ __('answered') }}</em></div>
<div><small>{{ __('Bookmarks') }}</small><strong>{{ num($stats['bookmarks']) }}</strong><em><a href="{{ route('qb.bookmarks') }}">{{ __('View') }}</a></em></div>
<div><small>{{ __('Wrong questions') }}</small><strong>{{ num($stats['mistakes']) }}</strong><em><a href="{{ route('qb.mistakes') }}">{{ __('Revise') }}</a></em></div>
</div>
@if ($recent->isNotEmpty())
<section class="lc-block"><div class="lc-block-head"><h2>{{ __('Continue practice') }}</h2></div>
@foreach ($recent as $r)<a href="{{ route('qb.fast.run', ['subject' => $r['id']]) }}" class="ld-course"><span class="ld-course-body"><strong>{{ __($r['subject']) }}</strong><small>{{ __('Fast practice') }}</small></span><span class="tbtn tbtn-red tbtn-sm">{!! icon('play') !!} {{ __('Continue') }}</span></a>@endforeach
</section>
@endif
<section class="lc-block qb-prog-list"><div class="lc-block-head"><h2>{{ __('Subject progress') }}</h2><small class="muted">{{ __('Reading and accuracy are separate') }}</small></div>
@forelse ($rows as $r)
<div class="ld-acc"><div><span>{{ __($r['name']) }}</span><b>{{ num($r['read_pct']) }}% {{ __('read') }}@if ($r['accuracy'] !== null) · {{ num($r['accuracy']) }}% {{ __('accuracy') }}@endif</b></div><span class="ld-acc-bar"><span class="good" style="width:{{ $r['read_pct'] }}%"></span></span></div>
@empty<p class="lc-empty">{{ __('Start reading and practising to see progress.') }}</p>@endforelse
</section>
</div></section>
@endsection
