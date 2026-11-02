@extends('layouts.student')
@section('title', __('Notifications'))

@section('dash')
<div class="dash-head"><h1>{{ __('Notifications') }}</h1><button type="button" class="tbtn tbtn-sm tbtn-ghostdark" data-push-toggle hidden>{!! icon('bell') !!} <span data-push-label>{{ __('Turn on notifications') }}</span></button></div>
<p class="muted small">{{ __('Turn on notifications to get class reminders and results on this phone or computer, even when the site is closed.') }}</p>
<div class="panel">
    @forelse ($items as $n)
        @php $d = $n->data; $ic = ['success' => 'check-circle', 'warning' => 'alert', 'danger' => 'x'][$d['kind'] ?? ''] ?? 'bell'; @endphp
        <div class="notif {{ $n->read_at ? '' : 'unread' }}">
            <span class="n-icon">{!! icon($ic) !!}</span>
            <div>
                <strong>{{ $d['title'] ?? __('Update') }}</strong>
                <p>{{ $d['message'] ?? '' }}</p>
                <time>{{ local_date($n->created_at, 'd M Y, h:i A') }}</time>
                @if (! empty($d['url']))<a href="{{ $d['url'] }}" class="small ms-2" style="margin-left:.6rem">{{ __('Open') }}</a>@endif
            </div>
        </div>
    @empty
        <p class="muted mb-0">{{ __('No notifications yet.') }}</p>
    @endforelse
    {{ $items->links() }}
</div>
@endsection
