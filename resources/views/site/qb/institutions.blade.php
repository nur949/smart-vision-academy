@extends('layouts.site')
@section('title', __('Institutions'))
@section('content')
<section class="pub-banner qb-banner"><div class="container"><nav class="tl-crumbs light"><a href="{{ route('qb.hub') }}">{{ __('Question Bank') }}</a>{!! icon('chevron-right') !!}<span>{{ __('Institutions') }}</span></nav><h1>{{ __('By institution') }}</h1></div></section>
<section class="tl-body qb-body"><div class="container">
@forelse ($institutions as $kind => $list)
<div class="qb-group"><h2>{{ __(\App\Models\QbInstitution::KINDS[$kind] ?? $kind) }}</h2><div class="qb-cat-grid">
@foreach ($list as $i)<a href="{{ route('qb.papers', ['institution' => $i->slug]) }}" class="qb-cat">@if ($i->logo)<img src="{{ media($i->logo) }}" alt="" class="qb-inst-logo" width="40" height="40" loading="lazy">@endif<strong>{{ $i->label() }}</strong><small>{{ trans_choice(':n paper|:n papers', (int) $i->papers_count, ['n' => num($i->papers_count)]) }}</small></a>@endforeach
</div></div>
@empty
<div class="ll-soon tp-empty">{!! icon('building') !!}<h3>{{ __('No institutions yet') }}</h3><p>{{ __('Papers are being added. Browse all papers meanwhile.') }}</p><a href="{{ route('qb.papers') }}" class="tbtn tbtn-red">{{ __('All papers') }}</a></div>
@endforelse
</div></section>
@endsection
