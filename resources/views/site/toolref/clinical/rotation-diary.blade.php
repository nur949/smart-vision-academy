@extends('site.toolref.layout')
@php($section = 'clinical')
@section('tool')
<div class="tr-split">
    <div>
        <p class="tr-lede">{{ __('A clinical diary turns each ward posting into learning you can show. Write a short entry after each shift: where you were, what you did, which skills you practised and one thing you learned.') }}</p>
        <h2 class="tr-h2">{{ __('What to write each day') }}</h2>
        <ol class="tr-steps">
            <li><strong>{{ __('Date, hospital and ward') }}</strong><span>{{ __('For example: Medicine ward, Dhaka Medical College Hospital, morning shift.') }}</span></li>
            <li><strong>{{ __('What you did') }}</strong><span>{{ __('Patients you cared for (no names), procedures you saw or helped with.') }}</span></li>
            <li><strong>{{ __('Skills practised') }}</strong><span>{{ __('Vital signs, IV cannula care, wound dressing, drug round.') }}</span></li>
            <li><strong>{{ __('Reflection') }}</strong><span>{{ __('What went well, what you would do differently, and what you will read about tonight.') }}</span></li>
        </ol>
    </div>
    <aside class="tr-panel">
        @auth
            <h2 class="tr-h2">{{ __('Your diary') }}</h2>
            <p class="muted">{{ __('Entries are private to your account. You can edit or delete them at any time.') }}</p>
            <a href="{{ route('student.diary.index') }}" class="btn btn-primary btn-block">{!! icon('calendar') !!} {{ __('Open my rotation diary') }}</a>
        @else
            <h2 class="tr-h2">{{ __('Keep your diary online') }}</h2>
            <p class="muted">{{ __('Log in to save dated entries to your account and see all your postings in one place.') }}</p>
            <a href="{{ route('login') }}" class="btn btn-primary btn-block">{!! icon('log-in') !!} {{ __('Log in') }}</a>
        @endauth
    </aside>
</div>
@endsection
