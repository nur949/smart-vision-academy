@extends('layouts.site')
@section('title', 'Professional training')
@section('description', setting('training_text', 'Professional training for nurses and midwives: clinical skills, leadership, research methods and more.'))

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Training' => null], 'kicker' => 'Professional training', 'title' => setting('training_title', 'Skills training for *working nurses*'), 'text' => setting('training_text', 'Short practical programmes with certified trainers. Register online and pay by mobile banking.')])

<section class="page-body" id="list-region" x-data="ajaxRegion" :class="busyClass">
    <div class="container">
        @if ($upcoming->isNotEmpty())
            <div class="grid grid-3" data-reveal-stagger>
                @foreach ($upcoming as $t)@include('site.training.card', ['t' => $t])@endforeach
            </div>
        @else
            <div class="empty">{!! icon('award') !!}<h3>No upcoming training right now</h3><p>Leave your number on the <a href="{{ route('contact', ['dept' => 'training']) }}">contact page</a> and we will tell you about the next one.</p></div>
        @endif
        @if ($past->isNotEmpty())
            <div class="section-head mt-4"><h2 style="font-size:1.5rem">Past programmes</h2></div>
            <div class="grid grid-3">@foreach ($past as $t)@include('site.training.card', ['t' => $t])@endforeach</div>
        @endif
    </div>
</section>
@endsection
