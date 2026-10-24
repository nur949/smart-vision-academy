@extends('layouts.site')
@section('title', $paper->label())
@section('content')
<section class="tl-body qb-body"><div class="container"><div class="ll-soon tp-empty" style="max-width:520px;margin:40px auto">{!! icon('lock') !!}<h3>{{ $error === 'course' ? __('For enrolled course students') : __('Sign in to open this paper') }}</h3><p>{{ $paper->label() }}</p>@guest<a href="{{ route('login') }}" class="tbtn tbtn-red mt-2">{{ __('Sign in') }}</a>@endguest @if ($error === 'course')<a href="{{ route('courses.index') }}" class="tbtn tbtn-red mt-2">{{ __('See courses') }}</a>@endif</div></div></section>
@endsection
