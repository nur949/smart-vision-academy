@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Weekly study planner for nursing students'))
@section('description', __('Plan what to study each day of the week, set minutes per topic and tick topics off as you finish. Free with a Smart Vision Academy account.'))
@include('site.toolstudy._assets')
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Study tools' => route('tools.study'), 'Study planner' => null], 'title' => 'Study *planner*', 'text' => 'Decide today what you will study each day this week, then tick it off.'])
<section class="page-body"><div class="container ts-narrow">
    <div class="ts-signin">
        <div class="ts-signin-preview" aria-hidden="true">
            @foreach ([['Sat', 'Cardiac cycle and ECG basics', '45', true], ['Sun', 'Insulin types and onset', '30', true], ['Mon', 'Stages of labour', '60', false], ['Tue', 'Model test: Medical-Surgical', '90', false]] as [$d, $t, $min, $done])
                <div class="ts-plan-row {{ $done ? 'is-done' : '' }}"><span class="ts-plan-day">{{ __($d) }}</span><span class="ts-plan-check">@if ($done){!! icon('check') !!}@endif</span><span class="ts-plan-title">{{ __($t) }}</span><span class="ts-plan-min">{{ __(':n min', ['n' => num($min)]) }}</span></div>
            @endforeach
        </div>
        <div class="ts-signin-text">
            <h2>{{ __('Sign in to use the planner') }}</h2>
            <p>{{ __('Your plan is saved to your account, so it is there on your phone and your computer. It is free.') }}</p>
            <div class="ts-done-actions">
                <a href="{{ route('login') }}" class="btn btn-primary">{{ __('Sign in') }}</a>
                @if (Route::has('register'))<a href="{{ route('register') }}" class="btn btn-outline">{{ __('Create a free account') }}</a>@endif
            </div>
        </div>
    </div>
</div></section>
@endsection
