@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Professional Training'))
@section('description', __('Professional training for nurses, midwives and health professionals: clinical, research, teaching and digital skills.'))
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Professional Training' => null], 'title' => setting('training_title', 'Professional Training for Nurses, Midwives and Health Professionals'), 'text' => setting('training_text', 'Find practical learning by topic, mode and upcoming batch.')])
<section class="page-body"><div class="container">
<form method="GET" class="tr-filters">
    <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Search training') }}" aria-label="{{ __('Search training') }}">
    <select class="select" name="category" data-autosubmit aria-label="{{ __('Category') }}"><option value="">{{ __('All categories') }}</option>@foreach (\App\Models\Taxonomy::TRAINING_CATEGORIES as $k => $l)<option value="{{ $k }}" @selected(request('category') === $k)>{{ __($l) }}</option>@endforeach</select>
    <select class="select" name="mode" data-autosubmit aria-label="{{ __('Mode') }}"><option value="">{{ __('Online, offline, hybrid') }}</option>@foreach (\App\Models\Taxonomy::TRAINING_MODES as $k => $l)<option value="{{ $k }}" @selected(request('mode') === $k)>{{ __($l) }}</option>@endforeach</select>
    <select class="select" name="when" data-autosubmit aria-label="{{ __('Date') }}"><option value="">{{ __('Any date') }}</option><option value="month" @selected(request('when') === 'month')>{{ __('Starting within a month') }}</option></select>
    <select class="select" name="price" data-autosubmit aria-label="{{ __('Price') }}"><option value="">{{ __('Free and paid') }}</option><option value="free" @selected(request('price') === 'free')>{{ __('Free') }}</option><option value="paid" @selected(request('price') === 'paid')>{{ __('Paid') }}</option></select>
</form>
<div class="ml-head"><h2>{{ __('Upcoming trainings') }}</h2></div>
@if ($upcoming->isNotEmpty())
<div class="tr-list">@foreach ($upcoming as $t)@include('site.training.card', ['t' => $t])@endforeach</div>
@else
<div class="empty">{!! icon('award') !!}<h3>{{ __('No trainings match') }}</h3><p><a href="{{ route('trainings.index') }}">{{ __('See all trainings') }}</a></p></div>
@endif
@if ($past->isNotEmpty())
<div class="ml-head mt-4"><h2>{{ __('Previous trainings') }}</h2></div>
<div class="tr-list">@foreach ($past as $t)@include('site.training.card', ['t' => $t])@endforeach</div>
@endif
<div class="split mt-4" style="align-items:start" id="institutional">
    <div class="sv-block sv-tint-b"><h2>{{ __('Training for your institution') }}</h2><p>{{ __('Hospitals, colleges and NGOs can request a training for their staff on any topic in our catalogue.') }}</p><ul class="include-list"><li>{!! icon('check-circle') !!} {{ __('Clinical and patient care skills') }}</li><li>{!! icon('check-circle') !!} {{ __('Research and data skills') }}</li><li>{!! icon('check-circle') !!} {{ __('Teaching, leadership and digital skills') }}</li></ul></div>
    @include('site.pages.inquiry-form', ['department' => 'training', 'heading' => 'Request institutional training', 'subject' => __('Institutional training'), 'detailed' => true])
</div>
<div class="sv-block mt-4"><h2>{{ __('Questions') }}</h2>
<details class="sv-faq"><summary>{{ __('How do I register?') }}</summary><p>{{ __('Open a training, choose Register, sign in, confirm your details and submit payment if the training is paid. We confirm after verifying the payment.') }}</p></details>
<details class="sv-faq"><summary>{{ __('What if no date is shown?') }}</summary><p>{{ __('Use Express Interest. We will contact you when a batch is confirmed.') }}</p></details>
<details class="sv-faq"><summary>{{ __('Do I get a certificate?') }}</summary><p>{{ __('Participants who complete the attendance and assessment conditions receive a certificate in their dashboard.') }}</p></details>
</div>
</div></section>
@endsection
