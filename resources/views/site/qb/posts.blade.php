@extends('layouts.site')
@section('title', __('Posts'))
@section('content')
<section class="pub-banner qb-banner"><div class="container"><nav class="tl-crumbs light"><a href="{{ route('qb.hub') }}">{{ __('Question Bank') }}</a>{!! icon('chevron-right') !!}<span>{{ __('Posts') }}</span></nav><h1>{{ __('By post') }}</h1><p>{{ __('Nurse and Midwife recruitment papers, selectable on their own.') }}</p></div></section>
<section class="tl-body qb-body"><div class="container">
@foreach ($posts as $group => $list)
<div class="qb-group"><h2>{{ __(\App\Models\QbPost::GROUPS[$group] ?? $group) }}</h2><div class="qb-cat-grid">
@foreach ($list as $p)<a href="{{ route('qb.papers', ['post' => $p->slug]) }}" class="qb-cat"><strong>{{ $p->label() }}</strong><small>{{ num($p->papers_count) }} {{ __('papers') }}</small></a>@endforeach
</div></div>
@endforeach
</div></section>
@endsection
