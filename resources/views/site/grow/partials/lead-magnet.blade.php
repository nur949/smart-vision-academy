{{-- Free PDF offer. Usage: @include('site.grow.partials.lead-magnet') or pass ['magnet' => $leadMagnet]. Renders nothing without an active magnet. --}}
@php
    $magnet = $magnet ?? \App\Models\LeadMagnet::active()->whereNotNull('file')->ordered()->first();
    $ready = $magnet ? session('grow_download') : null;
    $ready = $ready && (int) ($ready['magnet'] ?? 0) === $magnet?->id ? $ready['url'] : null;
    $lb = $errors->lead ?? new \Illuminate\Support\MessageBag();
@endphp
@if ($magnet)
@include('site.grow.partials.assets')
<div class="grow-lead" id="lead-{{ $magnet->id }}">
    <div class="grow-lead-copy {{ $magnet->cover ? 'has-cover' : '' }}">
        @if ($magnet->cover)<img src="{{ media($magnet->cover) }}" alt="" class="grow-lead-cover" width="96" height="128" loading="lazy">@endif
        <div>
            <h2>{{ $magnet->label() }}</h2>
            @if ($magnet->description)<p>{{ $magnet->description }}</p>@endif
            <ul>
                <li>{!! icon('check-circle') !!} {{ __('Free PDF, download right after you submit') }}</li>
                <li>{!! icon('check-circle') !!} {{ __('We also send the link to your phone') }}</li>
            </ul>
        </div>
    </div>

    @if ($ready)
        <div class="grow-ready" role="status">
            <strong>{{ __('Your file is ready.') }}</strong>
            <span class="small muted">{{ __('The download link works for 2 hours. We also sent it to your phone.') }}</span>
            <a href="{{ $ready }}" class="btn btn-primary btn-block">{!! icon('download') !!} {{ __('Download PDF') }}</a>
        </div>
    @else
        <form method="POST" action="{{ route('grow.leads.store') }}" class="grow-lead-form" novalidate>
            @csrf
            <input type="hidden" name="lead_magnet_id" value="{{ $magnet->id }}">
            <input type="hidden" name="source" value="{{ request()->path() }}">
            <div class="grow-hp" aria-hidden="true"><label for="lead-website-{{ $magnet->id }}">Website</label><input id="lead-website-{{ $magnet->id }}" name="website" tabindex="-1" autocomplete="off"></div>
            <div class="row2">
                <div class="field">
                    <label for="lead-name-{{ $magnet->id }}">{{ __('Your name') }}</label>
                    <input class="input" id="lead-name-{{ $magnet->id }}" name="name" value="{{ old('name', auth()->user()?->name) }}" required maxlength="120" autocomplete="name">
                    @if ($lb->has('name'))<div class="grow-err">{{ $lb->first('name') }}</div>@endif
                </div>
                <div class="field">
                    <label for="lead-phone-{{ $magnet->id }}">{{ __('Mobile number') }}</label>
                    <input class="input" id="lead-phone-{{ $magnet->id }}" name="phone" value="{{ old('phone', auth()->user()?->phone) }}" required inputmode="tel" autocomplete="tel" placeholder="01XXXXXXXXX">
                    @if ($lb->has('phone'))<div class="grow-err">{{ $lb->first('phone') }}</div>@endif
                </div>
            </div>
            <div class="field">
                <label for="lead-email-{{ $magnet->id }}">{{ __('Email (optional)') }}</label>
                <input type="email" class="input" id="lead-email-{{ $magnet->id }}" name="email" value="{{ old('email') }}" autocomplete="email">
                @if ($lb->has('email'))<div class="grow-err">{{ $lb->first('email') }}</div>@endif
            </div>
            <label class="check"><input type="checkbox" name="consent" value="1" required @checked(old('consent'))> <span>{{ __('Send me the file and admission updates by SMS. I can ask you to stop any time.') }}</span></label>
            @if ($lb->has('consent'))<div class="grow-err">{{ $lb->first('consent') }}</div>@endif
            <button class="btn btn-primary btn-block">{!! icon('download') !!} {{ __('Get the free PDF') }}</button>
        </form>
    @endif
</div>
@endif
