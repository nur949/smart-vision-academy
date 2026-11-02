@extends('teach.layout')
@section('title', __('Exams'))
@section('actions')
    <a href="{{ route('teach.questions.index') }}" class="btn btn-outline-secondary">{!! icon('clipboard-check') !!} {{ __('My questions') }}</a>
    <a href="{{ route('teach.exams.create') }}" class="btn btn-primary">{!! icon('plus') !!} {{ __('New exam') }}</a>
@endsection

@section('content')
<div class="card">
    <table class="table card-table table-vcenter">
        <thead><tr><th>{{ __('Exam') }}</th><th class="text-end">{{ __('Questions') }}</th><th class="text-end">{{ __('Minutes') }}</th><th class="text-end">{{ __('Attempts') }}</th><th>{{ __('Status') }}</th><th class="w-1"></th></tr></thead>
        <tbody>
        @forelse ($exams as $x)
            <tr>
                <td><a href="{{ route('teach.exams.questions', $x) }}" class="text-reset fw-medium">{{ $x->title }}</a><div class="small text-secondary">{{ $x->course?->title }} · {{ __($x->categoryLabel()) }}</div></td>
                <td class="text-end"><span class="badge {{ $x->questions_count ? 'bg-teal-lt' : 'bg-red-lt' }}">{{ num($x->questions_count) }}</span></td>
                <td class="text-end">{{ num($x->duration_minutes) }}</td>
                <td class="text-end">{{ num($x->attempts_count) }}</td>
                <td><span class="badge {{ $x->is_active ? 'bg-green-lt' : 'bg-secondary-lt' }}">{{ $x->is_active ? __('Open to students') : __('Draft') }}</span></td>
                <td class="text-nowrap">
                    <div class="btn-list flex-nowrap">
                        <a href="{{ route('teach.exams.questions', $x) }}" class="btn btn-sm btn-outline-secondary">{{ __('Questions') }}</a>
                        <a href="{{ route('teach.exams.edit', $x) }}" class="btn btn-sm btn-outline-secondary btn-icon" title="{{ __('Settings') }}" aria-label="{{ __('Settings') }}">{!! icon('settings') !!}</a>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-secondary py-5">{{ __('No exams for your courses yet.') }} <a href="{{ route('teach.exams.create') }}">{{ __('Create the first one') }}</a></td></tr>
        @endforelse
        </tbody>
    </table>
    @if ($exams->hasPages())<div class="card-footer">{{ $exams->links() }}</div>@endif
</div>
@endsection
