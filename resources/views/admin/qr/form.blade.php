@extends('layouts.admin')
@section('title', $qr->exists ? 'QR code '.$qr->code : 'New QR code')
@section('pretitle', 'Dynamic QR codes')
@section('actions')
    <a href="{{ route('admin.qr.index') }}" class="btn btn-outline-secondary">{!! icon('arrow-left') !!} All QR codes</a>
@endsection

@section('content')
<div class="row row-cards">
    <div class="col-lg-7">
        <form method="POST" action="{{ $qr->exists ? route('admin.qr.update', $qr) : route('admin.qr.store') }}" class="card">
            @csrf
            @if ($qr->exists) @method('PUT') @endif
            <div class="card-body">
                <div class="mb-3"><label class="form-label">Title <span class="text-danger">*</span></label><input class="form-control" name="title" value="{{ old('title', $qr->title) }}" required placeholder="For example: NGO Guide, Chapter 3 video"></div>
                <div class="mb-3"><label class="form-label">Printed in book</label>
                    <select name="book_id" class="form-select"><option value="">Not linked to a book</option>@foreach ($books as $id => $t)<option value="{{ $id }}" @selected(old('book_id', $qr->book_id) == $id)>{{ $t }}</option>@endforeach</select>
                </div>
                <div class="mb-3"><label class="form-label">Destination type</label>
                    <select name="target_type" class="form-select">@foreach (\App\Models\QrCode::TARGETS as $k => $l)<option value="{{ $k }}" @selected(old('target_type', $qr->target_type) === $k)>{{ $l }}</option>@endforeach</select>
                </div>
                @foreach ($targets as $type => $list)
                    <div class="mb-3" data-show-when="target_type={{ $type }}">
                        <label class="form-label">Choose {{ $type }}</label>
                        <select name="target_{{ $type }}" class="form-select">
                            <option value="">Select</option>
                            @foreach ($list as $id => $t)<option value="{{ $id }}" @selected($qr->target_type === $type && (int) $qr->target_id === $id)>{{ $t }}</option>@endforeach
                        </select>
                        @if ($type === 'resource')<div class="form-hint">Videos, PDFs and supplements live under Resources. Add one there first if needed.</div>@endif
                    </div>
                @endforeach
                <div class="mb-3" data-show-when="target_type=url"><label class="form-label">Web address</label><input class="form-control" name="target_url" value="{{ old('target_url', $qr->target_url) }}" placeholder="https://"></div>
                <div class="mb-3"><label class="form-label">Internal note</label><input class="form-control" name="note" value="{{ old('note', $qr->note) }}" placeholder="For example: page 112, 2nd edition"></div>
                <div class="mb-3">
                    <label class="form-label">Access</label>
                    <select name="access_level" class="form-select">
                        @foreach (['inherit' => 'Follow the destination', 'public' => 'Public (anyone)', 'login' => 'Logged-in users only', 'restricted' => 'Restricted (enrolled only)'] as $k => $l)
                            <option value="{{ $k }}" @selected(old('access_level', $qr->access_level ?? 'inherit') === $k)>{{ $l }}</option>
                        @endforeach
                    </select>
                    <div class="form-hint">QR access never replaces paid-course access.</div>
                </div>
                <label class="form-check"><input type="hidden" name="is_active" value="0"><input type="checkbox" class="form-check-input" name="is_active" value="1" @checked(old('is_active', $qr->is_active))><span class="form-check-label">Active</span></label>
            </div>
            <div class="card-footer d-flex gap-2">
                <button class="btn btn-primary">{!! icon('check') !!} Save</button>
                @if ($qr->exists)<button form="del-qr" class="btn btn-outline-danger ms-auto">{!! icon('trash') !!} Delete</button>@endif
            </div>
        </form>
        @if ($qr->exists)<form id="del-qr" method="POST" action="{{ route('admin.qr.destroy', $qr) }}" data-confirm="Delete this QR code? Printed copies will stop working.">@csrf @method('DELETE')</form>@endif
    </div>
    @if ($qr->exists)
        <div class="col-lg-5">
            <div class="card mb-3">
                <div class="card-body text-center">
                    <img src="{{ route('admin.qr.preview', $qr) }}" alt="QR code" class="qr-preview mb-3" style="width:220px;height:220px">
                    <div class="small text-secondary">Permanent link (print this)</div>
                    <div class="mb-3"><a href="{{ $qr->permanentUrl() }}" target="_blank" rel="noopener" class="font-monospace">{{ $qr->permanentUrl() }}</a></div>
                    <div class="btn-list justify-content-center">
                        <a href="{{ route('admin.qr.download', [$qr, 'png']) }}" class="btn btn-outline-primary">{!! icon('download') !!} PNG</a>
                        <a href="{{ route('admin.qr.download', [$qr, 'svg']) }}" class="btn btn-outline-primary">{!! icon('download') !!} SVG for print</a>
                    </div>
                </div>
            </div>
            <div class="card">
                <div class="card-header"><h3 class="card-title">Scans</h3><div class="card-actions"><strong>{{ $qr->scan_count }}</strong> total</div></div>
                <div class="card-body">
                    <div class="small text-secondary mb-2">Last scan: {{ $qr->last_scanned_at ? dhaka_time($qr->last_scanned_at) : 'never' }}</div>
                    @php $max = max(1, $daily->max() ?? 1); @endphp
                    <div class="d-flex align-items-end gap-1" style="height:90px">
                        @for ($d = 29; $d >= 0; $d--)
                            @php $day = now()->subDays($d)->toDateString(); $c = $daily[$day] ?? 0; @endphp
                            <span title="{{ $day }}: {{ $c }}" style="flex:1;border-radius:3px;background:{{ $c ? '#0f766e' : '#e5eaf0' }};height:{{ max(4, $c / $max * 100) }}%"></span>
                        @endfor
                    </div>
                    <div class="small text-secondary mt-1">Last 30 days</div>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
