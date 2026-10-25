@extends('layouts.admin')
@section('title', $res['title'])
@section('actions')
    @foreach ($res['extra_actions'] ?? [] as $a)
        <a href="{{ route($a[1], $a[3] ?? []) }}" class="btn btn-outline-secondary">{!! icon($a[2]) !!} {{ $a[0] }}</a>
    @endforeach
    @if ($res['export'] ?? false)
        <div class="dropdown">
            <button class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">{!! icon('download') !!} Export</button>
            <div class="dropdown-menu dropdown-menu-end">
                <a class="dropdown-item" href="{{ request()->fullUrlWithQuery(['export' => 'xlsx']) }}">Excel (.xlsx)</a>
                <a class="dropdown-item" href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}">CSV</a>
            </div>
        </div>
    @endif
    @if (($res['can_create'] ?? true) !== false)
        <a href="{{ route('admin.resource.create', array_merge([$res['key']], collect(request()->query())->filter(fn ($v, $k) => str_starts_with($k, 'f_'))->mapWithKeys(fn ($v, $k) => [substr($k, 2) => $v])->all())) }}" class="btn btn-primary">{!! icon('plus') !!} Add {{ strtolower($res['singular']) }}</a>
    @endif
@endsection

@section('content')
<div class="card">
    <div class="card-body border-bottom py-3">
        <form class="d-flex flex-wrap gap-2 align-items-center" method="GET">
            @if (! empty($res['search']))
                <div class="input-icon" style="min-width:240px">
                    <span class="input-icon-addon">{!! icon('search') !!}</span>
                    <input type="text" class="form-control" name="q" value="{{ request('q') }}" placeholder="Search {{ strtolower($res['title']) }}">
                </div>
            @endif
            @foreach ($filters as $col => $f)
                @unless ($f['chips'])
                    <select name="f_{{ $col }}" class="form-select w-auto" data-autosubmit>
                        <option value="">All {{ strtolower($f['label']) }}</option>
                        @foreach ($f['options'] as $val => $label)
                            <option value="{{ $val }}" @selected((string) request("f_$col") === (string) $val)>{{ \Illuminate\Support\Str::limit($label, 50) }}</option>
                        @endforeach
                    </select>
                @else
                    @if (request()->filled("f_$col"))<input type="hidden" name="f_{{ $col }}" value="{{ request("f_$col") }}">@endif
                @endunless
            @endforeach
            @if ($res['export'] ?? false)
                <input type="date" name="from" value="{{ request('from') }}" class="form-control w-auto" title="From date">
                <input type="date" name="to" value="{{ request('to') }}" class="form-control w-auto" title="To date">
            @endif
            <button class="btn btn-outline-secondary">Apply</button>
            @if (collect(request()->query())->except('page')->isNotEmpty())
                <a href="{{ route('admin.resource.index', $res['key']) }}" class="btn btn-sm btn-outline-secondary">Clear</a>
            @endif
        </form>
        @foreach ($filters as $col => $f)
            @if ($f['chips'] && count($f['options']))
                <div class="filter-chips mt-3">
                    <a href="{{ request()->fullUrlWithQuery(["f_$col" => null, 'page' => null]) }}" class="btn {{ request()->filled("f_$col") ? '' : 'active' }}">All</a>
                    @foreach ($f['options'] as $val => $label)
                        <a href="{{ request()->fullUrlWithQuery(["f_$col" => $val, 'page' => null]) }}" class="btn {{ (string) request("f_$col") === (string) $val ? 'active' : '' }}">{{ $label }}</a>
                    @endforeach
                </div>
            @endif
        @endforeach
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table table-hover">
            <thead>
            <tr>
                @foreach ($res['columns'] as $name => $col)
                    <th class="{{ in_array($col['type'] ?? '', ['image', 'toggle', 'icon']) ? 'w-1' : '' }}">{{ $col['label'] ?? '' }}</th>
                @endforeach
                <th class="w-1"></th>
            </tr>
            </thead>
            <tbody>
            @forelse ($items as $item)
                <tr>
                    @foreach ($res['columns'] as $name => $col)
                        <td>
                            @switch($col['type'] ?? 'text')
                                @case('image')
                                    @if ($item->{$name})
                                        <img src="{{ media($item->{$name}) }}" class="thumb" alt="" loading="lazy">
                                    @else
                                        <span class="thumb thumb-empty">{!! icon('image') !!}</span>
                                    @endif
                                    @break
                                @case('toggle')
                                    <label class="form-check form-switch m-0">
                                        <input class="form-check-input" type="checkbox" @checked($item->{$name}) data-toggle-url="{{ route('admin.resource.toggle', [$res['key'], $item->id]) }}" data-field="{{ $name }}">
                                    </label>
                                    @break
                                @case('relation')
                                    <span class="text-secondary">{{ \Illuminate\Support\Str::limit(data_get($item, $col['relation'].'.'.$col['attribute']) ?? '-', 50) }}</span>
                                    @break
                                @case('count')
                                    <span class="badge bg-secondary-lt">{{ $item->{$name.'_count'} }}</span>
                                    @break
                                @case('badge')
                                    @if ($item->{$name} !== null && $item->{$name} !== '')<span class="badge {{ status_badge((string) $item->{$name}) }}">{{ $col['options'][$item->{$name}] ?? str_replace('_', ' ', $item->{$name}) }}</span>@endif
                                    @break
                                @case('icon')
                                    <span class="text-teal">{!! icon($item->{$name}) !!}</span>
                                    @break
                                @case('code')
                                    <code class="small">{{ $item->{$name} }}</code>
                                    @break
                                @case('money')
                                    <span class="text-nowrap">{{ $item->{$name} !== null ? money($item->{$name}) : '-' }}</span>
                                    @break
                                @case('stock')
                                    @php $s = (int) $item->{$name}; @endphp
                                    <span class="badge {{ $s <= 0 ? 'bg-red-lt' : ($item->isLowStock() ? 'bg-yellow-lt' : 'bg-green-lt') }}">{{ $s <= 0 ? 'Out' : $s }}</span>
                                    @break
                                @case('date')
                                    <span class="text-secondary small text-nowrap">{{ $item->{$name} ? dhaka_time($item->{$name}) : '-' }}</span>
                                    @break
                                @case('review')
                                    @if ($item->{$name})
                                        <span class="badge bg-green-lt">Reviewed</span>
                                    @else
                                        <div class="d-flex align-items-center gap-1 flex-nowrap">
                                            <span class="badge bg-yellow-lt text-nowrap">Needs review</span>
                                            <form method="POST" action="{{ route($col['route'], $item->id) }}">
                                                @csrf
                                                <button class="btn btn-sm btn-ghost-secondary text-nowrap" title="Mark the explanation as reviewed">{!! icon('check') !!} Mark reviewed</button>
                                            </form>
                                        </div>
                                    @endif
                                    @break
                                @case('day')
                                    <span class="text-secondary small text-nowrap">{{ $item->{$name} ? dhaka_date($item->{$name}) : '-' }}</span>
                                    @break
                                @default
                                    @if ($loop->first || ($loop->index === 1 && ($res['columns'][array_key_first($res['columns'])]['type'] ?? '') === 'image'))
                                        <a href="{{ route('admin.resource.edit', [$res['key'], $item->id]) }}" class="fw-medium text-reset">{{ \Illuminate\Support\Str::limit(strip_tags((string) $item->{$name}), 80) }}</a>
                                    @else
                                        {{ \Illuminate\Support\Str::limit(strip_tags((string) $item->{$name}), 60) }}
                                    @endif
                            @endswitch
                        </td>
                    @endforeach
                    <td class="text-end text-nowrap">
                        <div class="btn-list flex-nowrap justify-content-end">
                            @foreach ($res['row_links'] ?? [] as $l)
                                <a href="{{ ($l[4] ?? null) ? route($l[1], $l[3]).'?'.$l[4].'='.$item->id : route($l[1], array_merge($l[3], [$item->id])) }}" class="btn btn-sm btn-outline-secondary" title="{{ $l[0] }}">{!! icon($l[2]) !!} <span class="d-none d-xl-inline">{{ $l[0] }}</span></a>
                            @endforeach
                            @if (($res['view_url'] ?? null) && $item->slug)
                                <a href="{{ route($res['view_url'], $item->slug) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary btn-icon" title="View on site">{!! icon('eye') !!}</a>
                            @endif
                            <a href="{{ route('admin.resource.edit', [$res['key'], $item->id]) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                            @if (($res['can_delete'] ?? true) !== false)
                                @unless (($p = $res['protect_delete'] ?? null) && $item->{$p})
                                    <form method="POST" action="{{ route('admin.resource.destroy', [$res['key'], $item->id]) }}" data-confirm="Delete this {{ strtolower($res['singular']) }}? This cannot be undone.">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger btn-icon" title="Delete">{!! icon('trash') !!}</button>
                                    </form>
                                @endunless
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($res['columns']) + 1 }}" class="text-center text-secondary py-5">
                        Nothing here yet.
                        @if (($res['can_create'] ?? true) !== false)<a href="{{ route('admin.resource.create', $res['key']) }}">Add the first {{ strtolower($res['singular']) }}</a>.@endif
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($items->hasPages())
        <div class="card-footer d-flex align-items-center flex-wrap gap-2">
            <p class="m-0 text-secondary">Showing {{ $items->firstItem() }} to {{ $items->lastItem() }} of {{ $items->total() }}</p>
            <div class="ms-auto">{{ $items->links() }}</div>
        </div>
    @else
        <div class="card-footer text-secondary small">{{ $items->total() }} {{ $items->total() === 1 ? 'record' : 'records' }}</div>
    @endif
</div>
@endsection
