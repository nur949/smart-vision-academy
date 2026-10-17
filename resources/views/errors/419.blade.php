@extends('layouts.site')
@section('title', 'Page expired')
@section('content')
<section class="page-body"><div class="container container-sm"><div class="empty">{!! icon('clock') !!}<h3>This page expired</h3><p>For your security, forms expire after a while. Go back, refresh the page and try again.</p><a href="{{ url()->previous() }}" class="btn btn-primary">Go back</a></div></div></section>
@endsection
