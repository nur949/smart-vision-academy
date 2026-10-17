@extends('layouts.site')
@section('title', 'No access')
@section('content')
<section class="page-body"><div class="container container-sm"><div class="empty">{!! icon('lock') !!}<h3>You do not have access to this page</h3><p>{{ $exception->getMessage() ?: 'Log in with the right account, or contact us if you think this is a mistake.' }}</p><div style="display:flex;gap:.6rem;justify-content:center;flex-wrap:wrap"><a href="{{ route('home') }}" class="btn btn-primary">Go home</a>@guest<a href="{{ route('login') }}" class="btn btn-outline">Log in</a>@endguest</div></div></div></section>
@endsection
