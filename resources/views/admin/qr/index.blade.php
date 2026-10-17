@extends('layouts.admin')
@section('title', 'Dynamic QR codes')
@section('pretitle', 'Resources')
@section('actions')
    <a href="{{ request()->fullUrlWithQuery(['export' => 'xlsx']) }}" class="btn btn-outline-secondary">{!! icon('download') !!} Export list</a>
    <a href="{{ route('admin.import', 'qr') }}" class="btn btn-outline-secondary">{!! icon('upload') !!} Bulk import</a>
    <a href="{{ route('admin.qr.create') }}" class="btn btn-primary">{!! icon('plus') !!} New QR code</a>
@endsection

@section('content')
<div class="alert alert-info">Print a code once. Change its destination here any time, and every printed copy follows. A general QR never opens paid course content for people who are not enrolled.</div>
<div class="card mb-3">
    <div class="card-body py-3">
        <form class="d-flex flex-wrap gap-2" method="GET">
            <input class="form-control" name="q" value="{{ request('q') }}" placeholder="Search title or code" style="max-width:260px">
            <select name="book" class="form-select w-auto" data-autosubmit><option value="">All books</option>@foreach ($books as $id => $t)<option value="{{ $id }}" @selected(request('book') == $id)>{{ \Illuminate\Support\Str::limit($t, 50) }}</option>@endforeach</select>
            <button class="btn btn-outline-secondary">Filter</button>
        </form>
    </div>
</div>
<div class="row row-cards">
    @forelse ($codes as $c)
        <div class="col-md-6 col-xl-4">
            <div class="card h-100">
                <div class="card-body d-flex gap-3">
                    <img src="{{ route('admin.qr.preview', $c) }}" alt="QR {{ $c->code }}" class="qr-preview" style="width:110px;height:110px" loading="lazy">
                    <div class="min-w-0">
                        <a href="{{ route('admin.qr.edit', $c) }}" class="fw-semibold text-reset d-block">{{ $c->title }}</a>
                        <code class="small">{{ $c->code }}</code> @unless ($c->is_active)<span class="badge bg-red-lt">Inactive</span>@endunless
                        <div class="small text-secondary mt-1 text-truncate" title="{{ $c->targetLabel() }}">{!! icon('arrow-right') !!} {{ $c->targetLabel() }}</div>
                        @if ($c->book)<div class="small text-secondary text-truncate">{!! icon('book') !!} {{ $c->book->title }}</div>@endif
                        <div class="small mt-1"><strong>{{ $c->scan_count }}</strong> scans</div>
                    </div>
                </div>
                <div class="card-footer d-flex gap-2">
                    <a href="{{ route('admin.qr.download', [$c, 'png']) }}" class="btn btn-sm btn-outline-secondary">PNG</a>
                    <a href="{{ route('admin.qr.download', [$c, 'svg']) }}" class="btn btn-sm btn-outline-secondary">SVG</a>
                    <a href="{{ route('admin.qr.edit', $c) }}" class="btn btn-sm btn-outline-primary ms-auto">Edit</a>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12"><div class="card"><div class="card-body text-center text-secondary py-5">No QR codes yet. <a href="{{ route('admin.qr.create') }}">Create the first one</a>.</div></div></div>
    @endforelse
</div>
@if ($codes->hasPages())<div class="mt-3">{{ $codes->links() }}</div>@endif
@endsection
