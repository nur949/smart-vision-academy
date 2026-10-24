@extends('layouts.site')
@section('body_class', 'pg-courses')
@section('title', __('Question Bank'))
@section('description', __('Year-wise question bank by subject for nursing admission, licensing and recruitment preparation.'))

@section('content')
<section class="tl-head">
    <div class="container">
        <nav class="tl-crumbs" aria-label="{{ __('Breadcrumb') }}"><a href="{{ route('home') }}">{{ __('Home') }}</a> {!! icon('chevron-right') !!} <span>{{ __('Question Bank') }}</span></nav>
        <h1>{{ __('Question Bank') }}</h1>
        <p>{{ __('Browse the MCQ bank by subject and year, then practise any set for free.') }}</p>
    </div>
</section>

<section class="tl-body">
    <div class="container">
        @if (empty($tree))
            <div class="empty">{!! icon('book-open') !!}<h3>{{ __('The question bank is being prepared') }}</h3><p>{{ __('Subjects and year-wise questions will appear here soon.') }}</p></div>
        @else
            <div class="tc-grid" style="grid-template-columns:repeat(auto-fill,minmax(260px,1fr));display:grid;gap:16px">
                @foreach ($tree as $s)
                    <div class="tc-subject">
                        <div class="tc-subject-head"><h3>{{ __($s['name']) }}</h3><span>{{ __(':n questions', ['n' => num($s['total'])]) }}</span></div>
                        <div class="tc-acc" style="padding:12px 14px">
                            @if (! empty($s['years']))
                                <ul style="list-style:none;margin:0 0 10px;padding:0">
                                    @foreach ($s['years'] as $year => $n)
                                        <li style="display:flex;justify-content:space-between;padding:4px 0;border-bottom:1px dashed var(--t-line)"><span>{{ $year }}</span><b>{{ num($n) }}</b></li>
                                    @endforeach
                                </ul>
                            @else
                                <p class="muted" style="margin:0 0 10px">{{ __('Year-wise sets are being added.') }}</p>
                            @endif
                            <a href="{{ route('practice.index') }}" class="tbtn tbtn-red tbtn-sm">{!! icon('timer') !!} {{ __('Practise') }}</a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endsection
