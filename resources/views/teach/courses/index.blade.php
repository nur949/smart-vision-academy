@extends('teach.layout')
@section('title', __('My courses'))

@section('content')
<div class="card">
    <table class="table card-table table-vcenter">
        <thead><tr><th>{{ __('Course') }}</th><th class="text-end">{{ __('Chapters') }}</th><th class="text-end">{{ __('Students') }}</th><th class="text-end">{{ __('Rating') }}</th><th>{{ __('Status') }}</th><th class="w-1"></th></tr></thead>
        <tbody>
        @forelse ($courses as $c)
            <tr>
                <td>
                    <a href="{{ route('teach.courses.show', $c) }}" class="text-reset fw-medium">{{ $c->title }}</a>
                    @if ($c->code)<div class="small text-secondary">{{ $c->code }}</div>@endif
                </td>
                <td class="text-end">{{ num($c->modules_count) }}</td>
                <td class="text-end">{{ num($c->students_count) }}</td>
                <td class="text-end">{{ $c->reviews_avg_rating ? num(round($c->reviews_avg_rating, 1)).' ('.num($c->reviews_count).')' : '-' }}</td>
                <td>
                    @if (! empty($pending[$c->id]))<span class="badge bg-yellow-lt">{{ __(':n waiting for approval', ['n' => num($pending[$c->id])]) }}</span>@endif
                    @unless ($c->is_active)<span class="badge bg-secondary-lt">{{ __('Hidden') }}</span>@endunless
                </td>
                <td class="text-nowrap">
                    <div class="btn-list flex-nowrap">
                        <a href="{{ route('teach.courses.show', $c) }}" class="btn btn-sm btn-outline-secondary">{{ __('Lessons') }}</a>
                        <a href="{{ route('teach.students', ['course' => $c->id]) }}" class="btn btn-sm btn-outline-secondary">{{ __('Progress') }}</a>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-secondary py-5">{{ __('No course is assigned to you yet. The academy office assigns courses.') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
