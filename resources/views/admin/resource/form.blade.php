@extends('layouts.admin')
@section('title', ($item->exists ? 'Edit ' : 'Add ').strtolower($res['singular']))
@section('pretitle', $res['title'])
@section('actions')
    <a href="{{ route('admin.resource.index', $res['key']) }}" class="btn btn-outline-secondary">{!! icon('arrow-left') !!} Back to list</a>
    @if ($item->exists)
        @foreach ($res['row_links'] ?? [] as $l)
            <a href="{{ ($l[4] ?? null) ? route($l[1], $l[3]).'?'.$l[4].'='.$item->id : route($l[1], array_merge($l[3], [$item->id])) }}" class="btn btn-outline-secondary">{!! icon($l[2]) !!} {{ $l[0] }}</a>
        @endforeach
        @if (($res['view_url'] ?? null) && $item->slug)
            <a href="{{ route($res['view_url'], $item->slug) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary">{!! icon('eye') !!} View on site</a>
        @endif
    @endif
@endsection

@php
    $main = collect($res['fields'])->filter(fn ($f) => empty($f['group']));
    $side = collect($res['fields'])->filter(fn ($f) => ! empty($f['group']))->groupBy(fn ($f) => $f['group'], true);
@endphp

@section('content')
<form method="POST" enctype="multipart/form-data"
      action="{{ $item->exists ? route('admin.resource.update', [$res['key'], $item->id]) : route('admin.resource.store', $res['key']) }}">
    @csrf
    @if ($item->exists) @method('PUT') @endif

    <div class="row row-cards">
        <div class="{{ $side->isNotEmpty() ? 'col-lg-8' : 'col-lg-9' }}">
            @if (! empty($res['form_intro']) && $item->exists)
                @include($res['form_intro'])
            @endif
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        @foreach ($main as $name => $field)
                            <div class="col-md-{{ $field['col'] ?? 12 }}">
                                @include('admin.partials.field', [
                                    'name' => $name, 'field' => $field, 'value' => $item->{$name},
                                    'locked' => ($l = $field['lock'] ?? null) && $item->exists && $item->{$l},
                                ])
                            </div>
                            @if ($name === 'question' && ! empty($res['custom_form']))
                                <div class="col-12">@include($res['custom_form'])</div>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        @if ($side->isNotEmpty())
            <div class="col-lg-4">
                @foreach ($side as $groupName => $fields)
                    <div class="card mb-3">
                        <div class="card-body">
                            <div class="form-section-title">{{ $groupName }}</div>
                            @foreach ($fields as $name => $field)
                                @include('admin.partials.field', ['name' => $name, 'field' => $field, 'value' => $item->{$name}])
                            @endforeach
                        </div>
                    </div>
                @endforeach
                @if ($item->exists)
                    <div class="text-secondary small px-1">Created {{ dhaka_time($item->created_at) }}<br>Last updated {{ dhaka_time($item->updated_at) }}</div>
                @endif
            </div>
        @endif
    </div>

    <div class="sticky-actions mt-3">
        <div class="d-flex gap-2">
            <button class="btn btn-primary">{!! icon('check') !!} {{ $item->exists ? 'Save changes' : 'Create '.strtolower($res['singular']) }}</button>
            <a href="{{ route('admin.resource.index', $res['key']) }}" class="btn btn-outline-secondary">Cancel</a>
        </div>
    </div>
</form>
@endsection
