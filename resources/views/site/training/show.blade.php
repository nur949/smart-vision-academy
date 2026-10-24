@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', $training->meta_title ?: $training->title)
@section('description', $training->meta_description ?: $training->excerpt)
@section('og_image', media($training->image) ?? '')

@php
    $av = $training->availability();
    $editable = $mine && $mine->kind === 'registration' && $mine->status === 'correction';
    $mode = __(\App\Models\Taxonomy::TRAINING_MODES[$training->mode] ?? 'Offline');
    $price = $training->isFree() ? __('Free') : money($training->fee);
    $seatsLeft = $training->seats ? $training->seatsLeft() : null;
    $seatPct = $training->seats ? (int) round(100 * ($training->seats - $seatsLeft) / max(1, $training->seats)) : 0;
    $deadline = $training->registration_deadline?->copy()->endOfDay() ?? $training->starts_at;
    $sections = array_filter([
        'overview' => ($training->description || $training->audience || $training->outcomes) ? __('Overview') : null,
        'sessions' => $training->modules ? __('Sessions') : null,
        'trainer' => $training->trainer ? __('Trainer') : null,
        'schedule' => ($training->schedule || $training->venue || $training->platform || $training->assessment || $training->certificate_note || $training->cancellation_terms) ? __('Schedule and venue') : null,
        'gallery' => $training->gallery ? __('Gallery') : null,
        'faq' => $training->faqs ? __('Questions') : null,
        'register' => __('Registration'),
    ]);
@endphp

@section('content')
<section class="trd-hero">
    <div class="container trd-hero-grid">
        <div class="trd-hero-text">
            <nav class="crumbs" aria-label="{{ __('Breadcrumb') }}">
                <a href="{{ route('home') }}">{{ __('Home') }}</a>{!! icon('chevron-right') !!}<a href="{{ route('trainings.index') }}">{{ __('Professional Training') }}</a>
            </nav>
            <div class="trd-badges">
                <span class="tr-badge {{ $av }}">{{ __($training->availabilityLabel()) }}</span>
                @if ($training->categoryLabel())<span class="trd-cat">{{ __($training->categoryLabel()) }}</span>@endif
            </div>
            <h1>{{ $training->title }}<span class="hd-cur" aria-hidden="true">_</span></h1>
            @if ($training->excerpt)<p class="trd-lead">{{ $training->excerpt }}</p>@endif
            <ul class="trd-facts">
                <li>{!! icon('calendar') !!}<span><small>{{ __('Date') }}</small>{{ $training->starts_at ? local_date($training->starts_at, 'd M Y, h:i A') : __('To be confirmed') }}</span></li>
                <li>{!! icon('monitor') !!}<span><small>{{ __('Mode') }}</small>{{ $mode }}</span></li>
                @if ($training->duration_hours)<li>{!! icon('clock') !!}<span><small>{{ __('Learning hours') }}</small>{{ __(':n hours', ['n' => num((float) $training->duration_hours)]) }}</span></li>@endif
                @if ($training->seats)<li>{!! icon('users') !!}<span><small>{{ __('Seats left') }}</small>{{ __(':left of :total', ['left' => num($seatsLeft), 'total' => num($training->seats)]) }}</span></li>@endif
            </ul>
        </div>
        @if ($training->image)
            <figure class="trd-media"><img src="{{ media($training->image) }}" alt="{{ $training->title }}" width="560" height="420" fetchpriority="high"></figure>
        @endif
    </div>
</section>

@if (count($sections) > 1)
    <nav class="trd-nav" x-data="sectionNav" @click="go" aria-label="{{ __('On this page') }}">
        <div class="container">@foreach ($sections as $id => $label)<a href="#{{ $id }}">{{ $label }}</a>@endforeach</div>
    </nav>
@endif

<section class="trd-body">
    <div class="container trd-grid">
        <div class="trd-main">
            @if (isset($sections['overview']))
                <section id="overview" class="trd-sec">
                    <h2>{{ __('Overview') }}</h2>
                    @if ($training->description)<div class="prose">{!! $training->description !!}</div>@endif
                    @if ($training->audience)
                        <div class="trd-note">{!! icon('users') !!}<div><strong>{{ __('Who should attend') }}</strong><p>{{ $training->audience }}</p></div></div>
                    @endif
                    @if ($training->outcomes)
                        <h3>{{ __('Learning outcomes') }}</h3>
                        <ul class="trd-outcomes">@foreach ($training->outcomes as $o)<li>{!! icon('check-circle') !!}<span>{{ $o }}</span></li>@endforeach</ul>
                    @endif
                    @if ($training->practical)
                        <div class="trd-note">{!! icon('award') !!}<div><strong>{{ __('Practical learning') }}</strong><p>{{ $training->practical }}</p></div></div>
                    @endif
                </section>
            @endif

            @if ($training->modules)
                <section id="sessions" class="trd-sec">
                    <h2>{{ __('Sessions') }}</h2>
                    <ol class="trd-steps">
                        @foreach ($training->modules as $i => $m)
                            <li><b>{{ num($i + 1) }}</b><div><strong>{{ $m['label'] ?? '' }}</strong>@if (! empty($m['value']))<span>{{ $m['value'] }}</span>@endif</div></li>
                        @endforeach
                    </ol>
                </section>
            @endif

            @if ($training->trainer)
                <section id="trainer" class="trd-sec">
                    <h2>{{ __('Trainer') }}</h2>
                    <div class="trd-trainer">
                        @if ($training->trainer_photo)<img src="{{ media($training->trainer_photo) }}" alt="{{ $training->trainer }}" width="72" height="72" loading="lazy">@else<span class="trd-avatar">{{ initials($training->trainer) }}</span>@endif
                        <div>
                            <strong>{{ $training->trainer }}</strong>
                            @if ($training->trainer_bio)<p>{{ $training->trainer_bio }}</p>@endif
                            @if ($training->provider)<small>{{ __('Provider: :name', ['name' => $training->provider]) }}</small>@endif
                        </div>
                    </div>
                </section>
            @endif

            @if (isset($sections['schedule']))
                <section id="schedule" class="trd-sec">
                    <h2>{{ __('Schedule and venue') }}</h2>
                    <div class="trd-info">
                        @if ($training->schedule)<div>{!! icon('clock') !!}<span><small>{{ __('Schedule') }}</small>{{ $training->schedule }}</span></div>@endif
                        @if ($training->venue)<div>{!! icon('map-pin') !!}<span><small>{{ __('Venue') }}</small>{{ $training->venue }}</span></div>@endif
                        @if ($training->platform)<div>{!! icon('monitor') !!}<span><small>{{ __('Platform') }}</small>{{ $training->platform }}</span></div>@endif
                        @if ($training->assessment || $training->certificate_note)<div>{!! icon('award') !!}<span><small>{{ __('Assessment and certificate') }}</small>{{ trim($training->assessment.' '.$training->certificate_note) }}</span></div>@endif
                        @if ($training->cancellation_terms)<div>{!! icon('alert') !!}<span><small>{{ __('Cancellation terms') }}</small>{{ $training->cancellation_terms }}</span></div>@endif
                    </div>
                </section>
            @endif

            @if ($training->gallery)
                <section id="gallery" class="trd-sec">
                    <h2>{{ __('Gallery') }}</h2>
                    <div class="trd-gallery">@foreach ($training->gallery as $g)<figure><img src="{{ media(is_array($g) ? ($g['value'] ?? '') : $g) }}" alt="{{ is_array($g) ? ($g['label'] ?? '') : '' }}" loading="lazy">@if (is_array($g) && ! empty($g['label']))<figcaption>{{ $g['label'] }}</figcaption>@endif</figure>@endforeach</div>
                </section>
            @endif

            @if ($training->faqs)
                <section id="faq" class="trd-sec">
                    <h2>{{ __('Questions') }}</h2>
                    <div class="trd-faq">
                        @foreach ($training->faqs as $f)
                            <div class="trd-faq-item" x-data="accordion" :class="stateClass">
                                <button type="button" @click="toggle" :aria-expanded="expanded">{{ $f['label'] ?? '' }}{!! icon('chevron-down') !!}</button>
                                <div class="trd-faq-panel" x-ref="panel"><p>{{ $f['value'] ?? '' }}</p></div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            <section id="register" class="trd-sec trd-register">
                <h2>{{ __('Registration') }}</h2>
                @if ($mine && ! $editable)
                    <div class="alert alert-info">{{ $mine->kind === 'interest' ? __('Your interest') : __('Your registration') }} <strong>{{ $mine->registration_no }}</strong>: {{ __(\App\Models\TrainingRegistration::STATUSES[$mine->status] ?? $mine->status) }}</div>
                    <a href="{{ route('student.trainings') }}" class="btn btn-outline">{{ __('My trainings') }}</a>
                @elseif ($av === 'open' || $editable)
                    @guest
                        <div class="trd-signin">
                            <p>{{ __('Sign in to register. New learners can create an account with their mobile number.') }}</p>
                            <a href="{{ route('login') }}" class="btn btn-accent">{{ __('Sign in to register') }}</a>
                        </div>
                    @else
                        @if ($editable)<div class="alert alert-warn">{{ __('Correction needed') }}: {{ $mine->admin_note }}</div>@endif
                        <form method="POST" action="{{ route('trainings.register', $training->slug) }}" enctype="multipart/form-data" class="trd-form">
                            @csrf
                            @include('site.partials.errors')
                            <div class="trd-form-grid">
                                <div class="field"><label for="tr_name">{{ __('Name') }}</label><input class="input" id="tr_name" name="name" value="{{ old('name', $mine->name ?? auth()->user()->name) }}" required></div>
                                <div class="field"><label for="tr_phone">{{ __('Mobile') }}</label><input class="input" id="tr_phone" name="phone" value="{{ old('phone', $mine->phone ?? auth()->user()->phone) }}" required inputmode="tel"></div>
                                <div class="field"><label for="tr_email">{{ __('Email') }}</label><input type="email" class="input" id="tr_email" name="email" value="{{ old('email', $mine->email ?? auth()->user()->email) }}"></div>
                                <div class="field"><label for="tr_org">{{ __('Workplace / institution') }}</label><input class="input" id="tr_org" name="organization" value="{{ old('organization', $mine->organization ?? '') }}"></div>
                                <div class="field"><label for="tr_des">{{ __('Designation') }}</label><input class="input" id="tr_des" name="designation" value="{{ old('designation', $mine->designation ?? '') }}"></div>
                            </div>
                            @unless ($training->isFree())@include('site.partials.payment-fields', ['methods' => $methods, 'amount' => $training->fee])@endunless
                            <label class="check"><input type="checkbox" name="confirm" value="1" required> <span>{{ $training->isFree() ? __('I have reviewed my details.') : __('I have reviewed my details and understand registration is confirmed after payment verification.') }}</span></label>
                            <button class="btn btn-primary mt-2">{{ $editable ? __('Resubmit registration') : __('Submit registration') }}</button>
                        </form>
                    @endguest
                @elseif ($av === 'coming_soon')
                    <p class="muted">{{ __('Dates are not confirmed yet. Leave your details and we will contact you.') }}</p>
                    <form method="POST" action="{{ route('trainings.interest', $training->slug) }}" id="interest" class="trd-form">
                        @csrf
                        <div class="trd-form-grid">
                            <div class="field"><input class="input" name="name" placeholder="{{ __('Name') }}" aria-label="{{ __('Name') }}" value="{{ auth()->user()?->name }}" required></div>
                            <div class="field"><input class="input" name="phone" placeholder="{{ __('Mobile') }}" aria-label="{{ __('Mobile') }}" value="{{ auth()->user()?->phone }}" required inputmode="tel"></div>
                            <div class="field"><input type="email" class="input" name="email" placeholder="{{ __('Email (optional)') }}" aria-label="{{ __('Email (optional)') }}" value="{{ auth()->user()?->email }}"></div>
                        </div>
                        <button class="btn btn-primary">{{ __('Express interest') }}</button>
                    </form>
                @else
                    <div class="alert alert-info">{{ $av === 'full' ? __('Registration is full for this batch.') : __('Registration is closed for this batch.') }}</div>
                @endif

                @if ($training->resource_file)
                    <div class="trd-materials">
                        <strong>{{ __('Participant materials') }}</strong>
                        <form method="GET" action="{{ route('trainings.resources', $training->slug) }}" class="trd-inline">
                            <input class="input" name="reg" placeholder="{{ __('Registration number') }}" aria-label="{{ __('Registration number') }}" style="text-transform:uppercase">
                            <input class="input" name="phone" placeholder="{{ __('Mobile used') }}" aria-label="{{ __('Mobile used') }}">
                            <button class="btn btn-outline">{{ __('Get materials') }}</button>
                        </form>
                    </div>
                @endif
            </section>
        </div>

        <aside class="trd-side">
            <div class="trd-card">
                <div class="trd-price">{{ $price }}</div>
                @if (in_array($av, ['open', 'coming_soon'], true) && $deadline && $deadline->isFuture())
                    <p class="trd-countdown" x-data="countdown" data-deadline="{{ $deadline->toIso8601String() }}" data-days="{{ __('days') }}" data-hours="{{ __('hours') }}" data-mins="{{ __('minutes') }}" data-left="{{ __('left') }}" data-ended-label="{{ __('Registration closed') }}">
                        {!! icon('clock') !!}<span x-text="label">{{ __('Register by :date', ['date' => local_date($deadline, 'd M Y')]) }}</span>
                    </p>
                @endif
                @if ($training->seats)
                    <div class="trd-seats">
                        <div class="trd-seats-row"><span>{{ __('Seats left') }}</span><b>{{ __(':left of :total', ['left' => num($seatsLeft), 'total' => num($training->seats)]) }}</b></div>
                        <div class="trd-bar" role="progressbar" aria-valuenow="{{ $seatPct }}" aria-valuemin="0" aria-valuemax="100" aria-label="{{ __('Seats filled') }}"><i style="width: {{ $seatPct }}%"></i></div>
                    </div>
                @endif
                <ul class="trd-card-list">
                    <li>{!! icon('calendar') !!}{{ $training->starts_at ? local_date($training->starts_at, 'd M Y, h:i A') : __('To be confirmed') }}</li>
                    <li>{!! icon('monitor') !!}{{ $mode }}</li>
                    @if ($training->duration_hours)<li>{!! icon('clock') !!}{{ __(':n hours', ['n' => num((float) $training->duration_hours)]) }}</li>@endif
                    @if ($training->certificate_note)<li>{!! icon('award') !!}{{ __('Certificate of participation') }}</li>@endif
                </ul>
                @if ($mine && ! $editable)
                    <a href="{{ route('student.trainings') }}" class="btn btn-outline btn-block">{{ __('My trainings') }}</a>
                @elseif ($av === 'open' || $editable)
                    <a href="#register" class="btn btn-primary btn-block">{{ __('Register now') }}</a>
                @elseif ($av === 'coming_soon')
                    <a href="#register" class="btn btn-primary btn-block">{{ __('Express interest') }}</a>
                @endif
            </div>
            <a href="{{ route('trainings.index') }}" class="trd-all">{!! icon('arrow-left') !!} {{ __('All trainings') }}</a>
        </aside>
    </div>
</section>

@if ($related->isNotEmpty())
    <section class="tsec tsec-grey">
        <div class="container">
            <div class="hm-head"><h2>{{ __('Related trainings') }}</h2><a href="{{ route('trainings.index') }}">{{ __('All trainings') }}</a></div>
            <div class="tr-list">@foreach ($related as $t)@include('site.training.card', ['t' => $t])@endforeach</div>
        </div>
    </section>
@endif

@if (in_array($av, ['open', 'coming_soon'], true))
    <div class="tr-sticky"><strong>{{ $price }}</strong><a href="#register" class="btn btn-primary">{{ $av === 'open' ? __('Register') : __('Express interest') }}</a></div>
@endif
@endsection
