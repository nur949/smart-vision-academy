@extends('teach.layout')
@section('title', __('Student questions'))

@section('content')
<div class="card">
    <div class="card-body border-bottom py-3">
        <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
            <div class="filter-chips">
                <a href="{{ request()->fullUrlWithQuery(['show' => null, 'page' => null]) }}" class="btn {{ $answered ? '' : 'active' }}">{{ __('Waiting for a reply') }} ({{ num($open) }})</a>
                <a href="{{ request()->fullUrlWithQuery(['show' => 'answered', 'page' => null]) }}" class="btn {{ $answered ? 'active' : '' }}">{{ __('Answered by me') }}</a>
            </div>
            <input type="hidden" name="show" value="{{ $answered ? 'answered' : '' }}">
            <select name="course" class="form-select w-auto ms-auto" data-autosubmit aria-label="{{ __('Course') }}">
                <option value="">{{ __('All my courses') }}</option>
                @foreach ($courses as $id => $t)<option value="{{ $id }}" @selected((int) request('course') === $id)>{{ $t }}</option>@endforeach
            </select>
        </form>
    </div>
    @forelse ($doubts as $d)
        <div class="t-doubt">
            <div class="d-flex flex-wrap gap-2 align-items-baseline">
                <strong>{{ $d->user?->name }}</strong>
                <span class="small text-secondary">{{ $d->course?->title }}@if ($d->batch) · {{ $d->batch->name }}@endif · {{ local_date($d->created_at, 'd M, h:i A') }}</span>
            </div>
            <p>{{ $d->body }}</p>
            @foreach ($d->replies as $r)
                <div class="t-reply small">
                    <strong>{{ $r->user?->name }}</strong> <span class="text-secondary">{{ local_date($r->created_at, 'd M, h:i A') }}</span>
                    <p>{{ $r->body }}</p>
                </div>
            @endforeach
            <form method="POST" action="{{ route('teach.doubts.reply', $d) }}" class="mt-2">
                @csrf
                <label class="visually-hidden" for="reply-{{ $d->id }}">{{ __('Your reply') }}</label>
                <textarea id="reply-{{ $d->id }}" name="body" rows="2" class="form-control mb-2" maxlength="3000" required placeholder="{{ __('Write your answer') }}"></textarea>
                <button class="btn btn-sm btn-primary">{!! icon('send') !!} {{ __('Reply') }}</button>
            </form>
        </div>
    @empty
        <div class="card-body text-center text-secondary py-5">{{ $answered ? __('You have not replied to any question yet.') : __('No question is waiting. Well done.') }}</div>
    @endforelse
    @if ($doubts->hasPages())<div class="card-footer">{{ $doubts->links() }}</div>@endif
</div>
@endsection
