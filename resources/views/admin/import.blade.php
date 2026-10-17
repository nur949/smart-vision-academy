@extends('layouts.admin')
@section('title', 'Bulk import: '.$def[0])
@section('pretitle', 'Data entry')

@section('content')
<div class="filter-chips mb-3">
    @foreach ($types as $k => $t)<a href="{{ route('admin.import', $k) }}" class="btn {{ $k === $type ? 'active' : '' }}">{{ $t[0] }}</a>@endforeach
    <a href="{{ route('admin.questions.import') }}" class="btn">Exam questions</a>
</div>
<div class="row row-cards">
    <div class="col-lg-6">
        <form method="POST" action="{{ route('admin.import.store', $type) }}" enctype="multipart/form-data" class="card">
            @csrf
            <div class="card-body">
                <div class="mb-3"><label class="form-label">Excel or CSV file <span class="text-danger">*</span></label><input type="file" name="file" class="form-control" accept=".xlsx,.csv" required></div>
                <p class="text-secondary small mb-0">Rows are matched by {{ ['courses' => 'course code', 'books' => 'SKU', 'resources' => 'title', 'qr' => 'QR code'][$type] }}. Importing the same sheet again updates those records instead of making duplicates. New category and subject names are created automatically.</p>
            </div>
            <div class="card-footer"><button class="btn btn-primary">{!! icon('upload') !!} Import {{ strtolower($def[0]) }}</button></div>
        </form>
        @if (session('import_errors'))
            <div class="card mt-3">
                <div class="card-header"><h3 class="card-title text-danger">Skipped rows</h3></div>
                <ul class="list-group list-group-flush">@foreach (session('import_errors') as $err)<li class="list-group-item small">{{ $err }}</li>@endforeach</ul>
            </div>
        @endif
    </div>
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Columns</h3></div>
            <div class="card-body">
                <p>First row must contain these headers. Bangla and English text both work; save CSV files as UTF-8.</p>
                <div class="d-flex flex-wrap gap-1 mb-3">@foreach ($def[2] as $col)<code>{{ $col }}</code>@endforeach</div>
                @if ($type === 'courses')<p class="small text-secondary">mode: online, offline or hybrid. deadline: YYYY-MM-DD. benefits: separate with |. programme: name or short name (for example Diploma NSM).</p>@endif
                @if ($type === 'books')<p class="small text-secondary">book_type: {{ implode(', ', array_keys(\App\Models\Taxonomy::BOOK_TYPES)) }}. stock: the new total; the change is recorded in the stock ledger.</p>@endif
                @if ($type === 'resources')<p class="small text-secondary">type: {{ implode(', ', array_keys(\App\Models\Taxonomy::RESOURCE_TYPES)) }}. access: public, login, course or batch. Upload files afterwards from the resource edit screen.</p>@endif
                @if ($type === 'qr')<p class="small text-secondary">target_type: resource, exam, book, course, page or url. target: the URL slug of the item (for example midwifery-chapter-2-video) or a full web address. Leave code empty to generate one.</p>@endif
                <div class="btn-list">
                    <a href="{{ route('admin.import.template', $type) }}" class="btn btn-outline-primary">{!! icon('download') !!} Excel template</a>
                    <a href="{{ route('admin.import.template', [$type, 'format' => 'csv']) }}" class="btn btn-outline-secondary">{!! icon('download') !!} CSV template</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
