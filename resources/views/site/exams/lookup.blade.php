@extends('layouts.site')
@section('body_class', 'pg-courses')
@section('title', __('Find your test result'))

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Tests' => route('exams.index'), 'Find result' => null], 'title' => 'Find your *test result*', 'text' => 'Use the Attempt ID shown after you submitted, and the mobile number you entered.'])
<section class="page-body">
    <div class="container result-lookup">
        <form method="GET" class="form-card">
            <div class="field"><label for="code">{{ __('Attempt ID') }}</label><input class="input" id="code" name="code" value="{{ old('code', request('code')) }}" required placeholder="{{ __('For example K7M2Q9XA') }}" style="text-transform:uppercase"></div>
            <div class="field"><label for="phone">{{ __('Mobile number') }}</label><input class="input" id="phone" name="phone" value="{{ old('phone') }}" required inputmode="tel" placeholder="01XXXXXXXXX"></div>
            <button class="btn btn-primary btn-block">{!! icon('search') !!} {{ __('Show result') }}</button>
            <p class="small muted center mt-2 mb-0">{{ __('Logged-in students see all results under') }} <a href="{{ route('student.exams') }}">{{ __('My exams') }}</a>.</p>
        </form>
    </div>
</section>
@endsection
