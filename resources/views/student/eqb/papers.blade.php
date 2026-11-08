@extends('layouts.student')
@section('title', __('My question papers'))
@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-eqb.css') }}?v={{ filemtime(public_path('assets/site/mod-eqb.css')) }}">@endpush

@section('dash')
<div class="ld-head">
    <div><small>{{ __('Question paper builder') }}</small><h1>{{ __('My question papers') }}</h1></div>
    <div class="ld-head-actions">
        <a href="{{ route('student.eqb.index') }}" class="tbtn tbtn-ghostdark">{!! icon('plus') !!} {{ __('Add questions') }}</a>
        <a href="{{ route('student.eqb.basket') }}" class="tbtn tbtn-red">{!! icon('file-text') !!} {{ __('Build paper') }} ({{ num($basketCount) }})</a>
    </div>
</div>

@if ($papers->count())
    <ul class="eq-papers">
        @foreach ($papers as $p)
            @php $n = count($p->question_ids ?: []); @endphp
            <li class="eq-paper">
                <div class="eq-paper-main">
                    <a href="{{ route('student.eqb.print', $p) }}" class="eq-paper-title">{{ $p->title }}</a>
                    @if ($p->exam_line)<span class="eq-paper-exam">{{ $p->exam_line }}</span>@endif
                    <span class="eq-paper-meta">
                        <span>{{ __(':n questions', ['n' => num($n)]) }}</span>
                        @if ($p->duration_minutes)<span>{{ __(':n minutes', ['n' => num($p->duration_minutes)]) }}</span>@endif
                        @if ($p->include_answers)<span>{{ __('With answer key') }}</span>@endif
                        <span>{{ __('Updated :d', ['d' => local_date($p->updated_at, 'd M Y, h:i A')]) }}</span>
                    </span>
                </div>
                <div class="eq-paper-acts">
                    <a href="{{ route('student.eqb.print', $p) }}" class="tbtn tbtn-sm tbtn-purple">{!! icon('printer') !!} {{ __('Open') }}</a>
                    <a href="{{ route('student.eqb.edit', $p) }}" class="tbtn tbtn-sm tbtn-ghostdark">{!! icon('edit') !!} {{ __('Edit') }}</a>
                    <form method="POST" action="{{ route('student.eqb.duplicate', $p) }}">@csrf<button class="tbtn tbtn-sm tbtn-ghostdark">{!! icon('layers') !!} {{ __('Duplicate') }}</button></form>
                    <form method="POST" action="{{ route('student.eqb.to-basket', $p) }}">@csrf<button class="tbtn tbtn-sm tbtn-ghostdark">{!! icon('clipboard') !!} {{ __('Questions to basket') }}</button></form>
                    <form method="POST" action="{{ route('student.eqb.destroy', $p) }}" data-confirm="{{ __('Delete this paper? This cannot be undone.') }}">@csrf @method('DELETE')<button class="tbtn tbtn-sm tbtn-ghostdark eq-del" aria-label="{{ __('Delete') }}">{!! icon('trash') !!} <span>{{ __('Delete') }}</span></button></form>
                </div>
            </li>
        @endforeach
    </ul>
    <div class="qx-pager">{{ $papers->links() }}</div>
@else
    <div class="eq-empty">
        {!! icon('file-text') !!}
        <h3>{{ __('No papers yet') }}</h3>
        <p>{{ __('Pick questions into your basket, then build and save your first paper.') }}</p>
        <a href="{{ route('student.eqb.index') }}" class="tbtn tbtn-red">{!! icon('plus') !!} {{ __('Find questions') }}</a>
    </div>
@endif
@endsection
