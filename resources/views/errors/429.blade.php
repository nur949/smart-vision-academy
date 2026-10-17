@extends('layouts.site')
@section('title', 'Too many requests')
@section('content')
<section class="page-body"><div class="container container-sm"><div class="empty">{!! icon('timer') !!}<h3>Please slow down</h3><p>Too many attempts from your connection. Wait a minute and try again.</p><a href="{{ route('home') }}" class="btn btn-primary">Go home</a></div></div></section>
@endsection
