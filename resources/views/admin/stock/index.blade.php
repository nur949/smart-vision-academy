@extends('layouts.admin')
@section('title', 'Stock')
@section('pretitle', 'Publications')
@section('actions')
    <a href="{{ request()->fullUrlWithQuery(['export' => 'xlsx']) }}" class="btn btn-outline-secondary">{!! icon('download') !!} Export stock</a>
@endsection

@section('content')
<div class="row row-cards">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body border-bottom py-3 d-flex flex-wrap gap-2 align-items-center">
                <form method="GET" class="d-flex gap-2"><input name="q" class="form-control" value="{{ request('q') }}" placeholder="Title, SKU, ISBN"><button class="btn btn-outline-secondary">Search</button></form>
                <div class="filter-chips ms-auto">
                    <a href="{{ request()->fullUrlWithQuery(['filter' => null]) }}" class="btn {{ request('filter') ? '' : 'active' }}">All books</a>
                    <a href="{{ request()->fullUrlWithQuery(['filter' => 'low']) }}" class="btn {{ request('filter') === 'low' ? 'active' : '' }}">Low and out of stock</a>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <thead><tr><th>Book</th><th>SKU</th><th class="text-end">Stock</th><th class="text-end">Warn at</th><th class="text-end">Sold</th></tr></thead>
                    <tbody>
                    @forelse ($books as $b)
                        <tr>
                            <td><a href="{{ route('admin.resource.edit', ['books', $b->id]) }}" class="text-reset">{{ $b->title }}</a></td>
                            <td><code class="small">{{ $b->sku }}</code></td>
                            <td class="text-end"><span class="badge {{ $b->stock <= 0 ? 'bg-red-lt' : ($b->isLowStock() ? 'bg-yellow-lt' : 'bg-green-lt') }}">{{ $b->stock }}</span></td>
                            <td class="text-end text-secondary">{{ $b->lowStockLevel() }}</td>
                            <td class="text-end">{{ $b->sold_count }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-secondary py-5">No books.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <form method="POST" action="{{ route('admin.stock.adjust') }}" class="card mb-3">
            @csrf
            <div class="card-header"><h3 class="card-title">Adjust stock</h3></div>
            <div class="card-body">
                <div class="mb-3"><label class="form-label">Book</label>
                    <select name="book_id" class="form-select" required><option value="">Choose a book</option>@foreach ($books->sortBy('title') as $b)<option value="{{ $b->id }}">{{ $b->title }} ({{ $b->stock }})</option>@endforeach</select>
                </div>
                <div class="row">
                    <div class="col-6 mb-3"><label class="form-label">Action</label>
                        <select name="mode" class="form-select"><option value="add">Add</option><option value="remove">Remove</option><option value="set">Set to</option></select>
                    </div>
                    <div class="col-6 mb-3"><label class="form-label">Quantity</label><input type="number" min="0" name="quantity" class="form-control" required></div>
                </div>
                <div class="mb-3"><label class="form-label">Reason</label>
                    <select name="reason" class="form-select">@foreach (['purchase', 'adjustment', 'damage', 'return'] as $r)<option value="{{ $r }}">{{ \App\Models\StockMovement::REASONS[$r] }}</option>@endforeach</select>
                </div>
                <div class="mb-3"><label class="form-label">Note</label><input name="note" class="form-control" placeholder="For example: print run 2, invoice 118"></div>
            </div>
            <div class="card-footer"><button class="btn btn-primary w-100 justify-content-center">Record change</button></div>
        </form>
        <div class="card">
            <div class="card-header"><h3 class="card-title">Recent movements</h3></div>
            <div class="list-group list-group-flush">
                @forelse ($movements as $m)
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between"><span class="small text-truncate me-2">{{ $m->book?->title }}</span><strong class="{{ $m->change < 0 ? 'text-red' : 'text-green' }}">{{ $m->change > 0 ? '+' : '' }}{{ $m->change }}</strong></div>
                        <div class="small text-secondary">{{ \App\Models\StockMovement::REASONS[$m->reason] ?? $m->reason }} {{ $m->note ? '· '.$m->note : '' }} · balance {{ $m->balance }} · {{ dhaka_time($m->created_at) }}</div>
                    </div>
                @empty
                    <div class="list-group-item small text-secondary">No movements yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
