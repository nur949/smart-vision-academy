@extends('layouts.admin')
@section('title', 'Search')
@section('pretitle', $q ? 'Results for "'.$q.'"' : 'Admin search')

@section('content')
<form method="GET" class="card mb-3"><div class="card-body d-flex gap-2"><input class="form-control" name="q" value="{{ $q }}" placeholder="Name, mobile, enrollment ID, order ID, attempt ID, transaction ID" autofocus><button class="btn btn-primary">Search</button></div></form>
@forelse ($results as $group => $items)
    <div class="card mb-3">
        <div class="card-header"><h3 class="card-title">{{ $group }}</h3></div>
        <div class="list-group list-group-flush">
            @foreach ($items as [$title, $sub, $url])
                <a href="{{ $url }}" class="list-group-item list-group-item-action"><div class="fw-medium">{{ $title }}</div><div class="small text-secondary">{{ $sub }}</div></a>
            @endforeach
        </div>
    </div>
@empty
    @if (mb_strlen($q) >= 2)<div class="card"><div class="card-body text-secondary text-center py-5">Nothing found.</div></div>@endif
@endforelse
@endsection
