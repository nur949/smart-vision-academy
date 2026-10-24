@extends('layouts.site')
@section('title', __('Institutions'))
@section('content')
<section class="pub-banner qb-banner"><div class="container"><nav class="tl-crumbs light"><a href="{{ route('qb.hub') }}">{{ __('Question Bank') }}</a>{!! icon('chevron-right') !!}<span>{{ __('Institutions') }}</span></nav><h1>{{ __('By institution') }}</h1></div></section>
<section class="tl-body qb-body"><div class="container">
@foreach ($institutions as $kind => $list)
<div class="qb-group"><h2>{{ __(\App\Models\QbInstitution::KINDS[$kind] ?? $kind) }}</h2><div class="qb-cat-grid">
@foreach ($list as $i)<a href="{{ route('qb.papers', ['institution' => $i->slug]) }}" class="qb-cat"><strong>{{ $i->label() }}</strong><small>{{ num($i->papers_count) }} {{ __('papers') }}</small></a>@endforeach
</div></div>
@endforeach
</div></section>
@endsection
