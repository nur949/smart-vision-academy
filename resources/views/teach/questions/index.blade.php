@extends('teach.layout')
@section('title', __('Question writing'))
@section('actions')
    <a href="{{ route('teach.exams.index') }}" class="btn btn-outline-secondary">{!! icon('timer') !!} {{ __('Exams') }}</a>
    <a href="{{ route('teach.questions.create') }}" class="btn btn-primary">{!! icon('plus') !!} {{ __('Write a question') }}</a>
@endsection

@section('content')
@php $statuses = ['pending' => __('Waiting for review'), 'approved' => __('Approved'), 'rejected' => __('Rejected')]; @endphp
<div class="card">
    <div class="card-body border-bottom py-3">
        <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
            <input type="search" name="q" value="{{ request('q') }}" class="form-control" style="max-width:260px" placeholder="{{ __('Search my questions') }}" aria-label="{{ __('Search my questions') }}">
            <div class="filter-chips">
                <a href="{{ request()->fullUrlWithQuery(['status' => null, 'page' => null]) }}" class="btn {{ request('status') ? '' : 'active' }}">{{ __('All') }}</a>
                @foreach ($statuses as $k => $label)
                    <a href="{{ request()->fullUrlWithQuery(['status' => $k, 'page' => null]) }}" class="btn {{ request('status') === $k ? 'active' : '' }}">{{ $label }} ({{ num($counts[$k] ?? 0) }})</a>
                @endforeach
            </div>
        </form>
    </div>
    <table class="table card-table table-vcenter">
        <thead><tr><th>{{ __('Question') }}</th><th>{{ __('Subject') }}</th><th>{{ __('Answer') }}</th><th>{{ __('Status') }}</th><th class="w-1"></th></tr></thead>
        <tbody>
        @forelse ($questions as $q)
            <tr>
                <td class="t-q">
                    {{ \Illuminate\Support\Str::limit($q->question, 140) }}
                    @if ($q->approval_status === 'rejected' && $q->review_note)<div class="small text-danger">{{ __('Review note: :note', ['note' => $q->review_note]) }}</div>@endif
                </td>
                <td class="small">{{ $q->subject?->name }}@if ($q->topic)<div class="text-secondary">{{ $q->topic }}</div>@endif</td>
                <td><strong>{{ $q->correctLetter() }}</strong></td>
                <td><span class="badge {{ status_badge($q->approval_status) }}">{{ $statuses[$q->approval_status] ?? $q->approval_status }}</span></td>
                <td><a href="{{ route('teach.questions.edit', $q) }}" class="btn btn-sm btn-outline-secondary btn-icon" title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}">{!! icon('edit') !!}</a></td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center text-secondary py-5">{{ __('You have not written any questions yet.') }} <a href="{{ route('teach.questions.create') }}">{{ __('Write the first one') }}</a></td></tr>
        @endforelse
        </tbody>
    </table>
    @if ($questions->hasPages())<div class="card-footer">{{ $questions->links() }}</div>@endif
</div>
@endsection
