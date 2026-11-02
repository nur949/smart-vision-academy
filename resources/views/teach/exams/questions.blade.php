@extends('teach.layout')
@section('title', __('Exam questions'))
@section('pretitle', $exam->title)
@section('actions')
    <a href="{{ route('teach.exams.edit', $exam) }}" class="btn btn-outline-secondary">{!! icon('settings') !!} {{ __('Settings') }}</a>
    <a href="{{ route('teach.questions.create') }}" class="btn btn-outline-secondary">{!! icon('plus') !!} {{ __('Write a question') }}</a>
    <a href="{{ route('exams.show', $exam->slug) }}" target="_blank" rel="noopener" class="btn btn-primary">{!! icon('eye') !!} {{ __('Preview') }}</a>
@endsection

@section('content')
<div class="row row-cards">
    <div class="col-xl-6">
        <div class="card">
            <div class="card-header"><h3 class="card-title">{{ __('In this exam: :n questions, :m marks', ['n' => num($exam->questions->count()), 'm' => num($exam->totalMarks())]) }}</h3></div>
            @if ($exam->questions->isEmpty())
                <div class="card-body text-secondary">{{ __('No questions yet. Tick questions from the bank and add them.') }}</div>
            @else
                <ul class="t-list">
                    @foreach ($exam->questions as $q)
                        <li>
                            <span class="text-secondary small">{{ num($loop->iteration) }}</span>
                            <div class="t-main t-q"><span class="small">{{ \Illuminate\Support\Str::limit($q->question, 160) }}</span><small class="d-block">{{ $q->subject?->name }} · {{ __('Answer') }}: <strong>{{ $q->correctLetter() }}</strong></small></div>
                            <form method="POST" action="{{ route('teach.exams.detach', $exam) }}" class="t-act">
                                @csrf <input type="hidden" name="question_id" value="{{ $q->id }}">
                                <button class="btn btn-sm btn-outline-danger btn-icon" title="{{ __('Remove from exam') }}" aria-label="{{ __('Remove from exam') }}">{!! icon('x') !!}</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    <div class="col-xl-6">
        <div class="card">
            <div class="card-header"><h3 class="card-title">{{ __('Approved questions you can add') }}</h3></div>
            <div class="card-body border-bottom">
                <form method="GET" class="d-flex flex-wrap gap-2">
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control" style="max-width:200px" placeholder="{{ __('Search text') }}" aria-label="{{ __('Search text') }}">
                    <select name="subject" class="form-select w-auto" data-autosubmit aria-label="{{ __('Subject') }}"><option value="">{{ __('All my subjects') }}</option>@foreach ($subjects as $id => $n)<option value="{{ $id }}" @selected(request('subject') == $id)>{{ $n }}</option>@endforeach</select>
                    <button class="btn btn-outline-secondary">{{ __('Filter') }}</button>
                </form>
            </div>
            <form method="POST" action="{{ route('teach.exams.attach', $exam) }}">
                @csrf
                <div class="list-group list-group-flush" style="max-height:620px;overflow:auto">
                    @forelse ($bank as $q)
                        <label class="list-group-item d-flex gap-2">
                            <input type="checkbox" class="form-check-input mt-1 flex-shrink-0" name="question_ids[]" value="{{ $q->id }}">
                            <span class="t-q"><span class="small">{{ \Illuminate\Support\Str::limit($q->question, 160) }}</span><small class="d-block text-secondary">{{ $q->subject?->name }}@if ($q->topic) · {{ $q->topic }}@endif</small></span>
                        </label>
                    @empty
                        <div class="list-group-item text-secondary">{{ __('No approved questions match. New questions appear here after the academy approves them.') }}</div>
                    @endforelse
                </div>
                @if ($bank->isNotEmpty())
                    <div class="card-footer d-flex flex-wrap gap-2 align-items-center justify-content-between">
                        <button class="btn btn-primary">{!! icon('plus') !!} {{ __('Add ticked questions') }}</button>
                        {{ $bank->links() }}
                    </div>
                @endif
            </form>
        </div>
    </div>
</div>
@endsection
