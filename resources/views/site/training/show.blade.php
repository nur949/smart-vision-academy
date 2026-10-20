@extends('layouts.site')
@section('title', $training->meta_title ?: $training->title)
@section('description', $training->meta_description ?: $training->excerpt)
@section('og_image', media($training->image) ?? '')

@php
    $av = $training->availability();
    $editable = $mine && $mine->kind === 'registration' && $mine->status === 'correction';
@endphp

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Professional Training' => route('trainings.index'), $training->title => null], 'title' => $training->title, 'text' => $training->excerpt])

<section class="page-body">
    <div class="container detail-layout">
        <article>
            <dl class="sv-factgrid">
                <div><dt>{{ __('Status') }}</dt><dd><span class="tr-badge {{ $av }}">{{ __($training->availabilityLabel()) }}</span></dd></div>
                @if ($training->categoryLabel())<div><dt>{{ __('Category') }}</dt><dd>{{ __($training->categoryLabel()) }}</dd></div>@endif
                <div><dt>{{ __('Mode') }}</dt><dd>{{ __(\App\Models\Taxonomy::TRAINING_MODES[$training->mode] ?? 'Offline') }}</dd></div>
                <div><dt>{{ __('Date') }}</dt><dd>{{ $training->starts_at ? local_date($training->starts_at, 'd M Y, h:i A') : __('To be confirmed') }}</dd></div>
                @if ($training->duration_hours)<div><dt>{{ __('Learning hours') }}</dt><dd>{{ __(':n hours', ['n' => num((float) $training->duration_hours)]) }}</dd></div>@endif
                <div><dt>{{ __('Fee') }}</dt><dd>{{ $training->isFree() ? __('Free') : money($training->fee) }}</dd></div>
                @if ($training->seats)<div><dt>{{ __('Seats left') }}</dt><dd>{{ __(':left of :total', ['left' => num($training->seatsLeft()), 'total' => num($training->seats)]) }}</dd></div>@endif
            </dl>

            @if ($training->image)<img src="{{ media($training->image) }}" alt="{{ $training->title }}" style="border-radius:14px;margin-bottom:1rem">@endif
            @if ($training->description)<div class="sv-block"><h2>{{ __('Overview') }}</h2><div class="prose">{!! $training->description !!}</div></div>@endif
            @if ($training->audience)<div class="sv-block sv-tint-a"><h2>{{ __('Who should attend') }}</h2><p>{{ $training->audience }}</p></div>@endif
            @if ($training->outcomes)<div class="sv-block"><h2>{{ __('Learning outcomes') }}</h2><ul class="include-list">@foreach ($training->outcomes as $o)<li>{!! icon('check-circle') !!} {{ $o }}</li>@endforeach</ul></div>@endif
            @if ($training->modules)
                <div class="sv-block"><h2>{{ __('Sessions') }}</h2><div class="tr-modules">@foreach ($training->modules as $i => $m)<div class="tr-module"><strong>{{ num($i + 1) }}. {{ $m['label'] ?? '' }}</strong><span>{{ $m['value'] ?? '' }}</span></div>@endforeach</div></div>
            @endif
            @if ($training->practical)<div class="sv-block sv-tint-b"><h2>{{ __('Practical learning') }}</h2><p>{{ $training->practical }}</p></div>@endif
            @if ($training->trainer)
                <div class="sv-block sv-mentor">
                    @if ($training->trainer_photo)<img src="{{ media($training->trainer_photo) }}" alt="{{ $training->trainer }}" loading="lazy">@else<span class="sv-ic">{!! icon('user') !!}</span>@endif
                    <div><h2>{{ $training->trainer }}</h2>@if ($training->trainer_bio)<p>{{ $training->trainer_bio }}</p>@endif @if ($training->provider)<p class="small muted">{{ __('Provider: :name', ['name' => $training->provider]) }}</p>@endif</div>
                </div>
            @endif
            @if ($training->schedule || $training->venue || $training->platform)
                <div class="sv-block"><h2>{{ __('Schedule and venue') }}</h2>
                    @if ($training->schedule)<p>{!! icon('clock') !!} {{ $training->schedule }}</p>@endif
                    @if ($training->venue)<p>{!! icon('map-pin') !!} {{ $training->venue }}</p>@endif
                    @if ($training->platform)<p>{!! icon('monitor') !!} {{ $training->platform }}</p>@endif
                </div>
            @endif
            @if ($training->assessment || $training->certificate_note)
                <div class="sv-block sv-tint-c"><h2>{{ __('Assessment and certificate') }}</h2>@if ($training->assessment)<p>{{ $training->assessment }}</p>@endif @if ($training->certificate_note)<p>{{ $training->certificate_note }}</p>@endif</div>
            @endif
            @if ($training->cancellation_terms)<div class="sv-block"><h2>{{ __('Cancellation terms') }}</h2><p>{{ $training->cancellation_terms }}</p></div>@endif
            @if ($training->gallery)<div class="sv-block"><h2>{{ __('Gallery') }}</h2><div class="sv-gallery">@foreach ($training->gallery as $g)<figure><img src="{{ media(is_array($g) ? ($g['value'] ?? '') : $g) }}" alt="" loading="lazy">@if (is_array($g) && ! empty($g['label']))<figcaption>{{ $g['label'] }}</figcaption>@endif</figure>@endforeach</div></div>@endif
            @if ($training->faqs)<div class="sv-block"><h2>{{ __('Questions') }}</h2>@foreach ($training->faqs as $f)<details class="sv-faq"><summary>{{ $f['label'] ?? '' }}</summary><p>{{ $f['value'] ?? '' }}</p></details>@endforeach</div>@endif
        </article>

        <aside>
            <div class="summary-card" id="register">
                <h3>{{ $training->isFree() ? __('Free') : money($training->fee) }}</h3>
                <p class="small muted">{{ __($training->availabilityLabel()) }}@if ($training->registration_deadline) · {{ __('Register by :date', ['date' => local_date($training->registration_deadline, 'd M Y')]) }}@endif</p>

                @if ($mine && ! $editable)
                    <div class="alert alert-info">{{ $mine->kind === 'interest' ? __('Your interest') : __('Your registration') }} <strong>{{ $mine->registration_no }}</strong>: {{ __(\App\Models\TrainingRegistration::STATUSES[$mine->status] ?? $mine->status) }}</div>
                    <a href="{{ route('student.trainings') }}" class="btn btn-outline btn-block">{{ __('My trainings') }}</a>
                @elseif ($av === 'open' || $editable)
                    @guest
                        <p class="small">{{ __('Sign in to register. New learners can create an account with their mobile number.') }}</p>
                        <a href="{{ route('login') }}" class="btn btn-accent btn-block">{{ __('Sign in to register') }}</a>
                    @else
                        @if ($editable)<div class="alert alert-warn">{{ __('Correction needed') }}: {{ $mine->admin_note }}</div>@endif
                        <form method="POST" action="{{ route('trainings.register', $training->slug) }}" enctype="multipart/form-data">
                            @csrf
                            @include('site.partials.errors')
                            <div class="field"><label>{{ __('Name') }}</label><input class="input" name="name" value="{{ old('name', $mine->name ?? auth()->user()->name) }}" required></div>
                            <div class="field"><label>{{ __('Mobile') }}</label><input class="input" name="phone" value="{{ old('phone', $mine->phone ?? auth()->user()->phone) }}" required inputmode="tel"></div>
                            <div class="field"><label>{{ __('Email') }}</label><input type="email" class="input" name="email" value="{{ old('email', $mine->email ?? auth()->user()->email) }}"></div>
                            <div class="field"><label>{{ __('Workplace / institution') }}</label><input class="input" name="organization" value="{{ old('organization', $mine->organization ?? '') }}"></div>
                            <div class="field"><label>{{ __('Designation') }}</label><input class="input" name="designation" value="{{ old('designation', $mine->designation ?? '') }}"></div>
                            @unless ($training->isFree())@include('site.partials.payment-fields', ['methods' => $methods, 'amount' => $training->fee])@endunless
                            <label class="check"><input type="checkbox" name="confirm" value="1" required> <span>{{ $training->isFree() ? __('I have reviewed my details.') : __('I have reviewed my details and understand registration is confirmed after payment verification.') }}</span></label>
                            <button class="btn btn-primary btn-block mt-2">{{ $editable ? __('Resubmit registration') : __('Submit registration') }}</button>
                        </form>
                    @endguest
                @elseif ($av === 'coming_soon')
                    <p class="small">{{ __('Dates are not confirmed yet. Leave your details and we will contact you.') }}</p>
                    <form method="POST" action="{{ route('trainings.interest', $training->slug) }}" id="interest">
                        @csrf
                        <div class="field"><input class="input" name="name" placeholder="{{ __('Name') }}" value="{{ auth()->user()?->name }}" required></div>
                        <div class="field"><input class="input" name="phone" placeholder="{{ __('Mobile') }}" value="{{ auth()->user()?->phone }}" required inputmode="tel"></div>
                        <div class="field"><input type="email" class="input" name="email" placeholder="{{ __('Email (optional)') }}" value="{{ auth()->user()?->email }}"></div>
                        <button class="btn btn-primary btn-block">{{ __('Express interest') }}</button>
                    </form>
                @else
                    <div class="alert alert-info">{{ $av === 'full' ? __('Registration is full for this batch.') : __('Registration is closed for this batch.') }}</div>
                @endif

                @if ($training->resource_file)
                    <hr>
                    <p class="small muted">{{ __('Participant materials') }}</p>
                    <form method="GET" action="{{ route('trainings.resources', $training->slug) }}">
                        <div class="field"><input class="input" name="reg" placeholder="{{ __('Registration number') }}" style="text-transform:uppercase"></div>
                        <div class="field"><input class="input" name="phone" placeholder="{{ __('Mobile used') }}"></div>
                        <button class="btn btn-outline btn-block">{{ __('Get materials') }}</button>
                    </form>
                @endif
            </div>
            @foreach ($related as $r)
                <a href="{{ $r->url() }}" class="res-card mt-2"><span class="res-icon">{!! icon('award') !!}</span><span><span class="tag tag-teal">{{ __($r->availabilityLabel()) }}</span><h3>{{ $r->title }}</h3></span></a>
            @endforeach
            <a href="{{ route('trainings.index') }}" class="btn btn-outline btn-block mt-2">{{ __('All trainings') }}</a>
        </aside>
    </div>
</section>
@if (in_array($av, ['open', 'coming_soon'], true))
    <div class="tr-sticky"><strong>{{ $training->isFree() ? __('Free') : money($training->fee) }}</strong><a href="#{{ $av === 'open' ? 'register' : 'interest' }}" class="btn btn-primary">{{ $av === 'open' ? __('Register') : __('Express interest') }}</a></div>
@endif
@endsection
