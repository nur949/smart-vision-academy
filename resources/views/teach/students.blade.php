@extends('teach.layout')
@section('title', __('Student progress'))
@section('pretitle', $course?->title ?? __('Teacher panel'))

@section('content')
<div class="card">
    <div class="card-body border-bottom py-3">
        <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
            <select name="course" class="form-select w-auto" data-autosubmit aria-label="{{ __('Course') }}">
                @foreach ($courses as $id => $t)<option value="{{ $id }}" @selected($course?->id === $id)>{{ $t }}</option>@endforeach
            </select>
            @if ($batches->isNotEmpty())
                <select name="batch" class="form-select w-auto" data-autosubmit aria-label="{{ __('Batch') }}">
                    <option value="">{{ __('Every batch') }}</option>
                    @foreach ($batches as $id => $n)<option value="{{ $id }}" @selected((int) request('batch') === $id)>{{ $n }}</option>@endforeach
                </select>
            @endif
            <div class="filter-chips">
                <a href="{{ request()->fullUrlWithQuery(['show' => null, 'page' => null]) }}" class="btn {{ request('show') ? '' : 'active' }}">{{ __('All') }}</a>
                <a href="{{ request()->fullUrlWithQuery(['show' => 'active', 'page' => null]) }}" class="btn {{ request('show') === 'active' ? 'active' : '' }}">{{ __('Active this week') }}</a>
                <a href="{{ request()->fullUrlWithQuery(['show' => 'behind', 'page' => null]) }}" class="btn {{ request('show') === 'behind' ? 'active' : '' }}">{{ __('Falling behind') }}</a>
            </div>
            @if ($course)<span class="ms-auto small text-secondary">{{ __('Class average: :p%', ['p' => num($cohort)]) }}</span>@endif
        </form>
    </div>
    <table class="table card-table table-vcenter">
        <thead><tr><th>{{ __('Student') }}</th><th>{{ __('Lessons done') }}</th><th>{{ __('Last active') }}</th><th class="text-end">{{ __('Exam average') }}</th><th>{{ __('Flag') }}</th></tr></thead>
        <tbody>
        @forelse ($students as $r)
            <tr>
                <td><span class="fw-medium">{{ $r['name'] }}</span><div class="small text-secondary">{{ $r['batch'] ?? '' }}@if ($r['phone']) · {{ $r['phone'] }}@endif</div></td>
                <td>
                    <div class="t-progress {{ $r['behind'] ? 'is-low' : '' }}"><span class="bar"><span style="width:{{ $r['percent'] }}%"></span></span><b>{{ num($r['percent']) }}%</b></div>
                    <div class="small text-secondary">{{ __(':done of :total', ['done' => num($r['done']), 'total' => num($r['total'])]) }}</div>
                </td>
                <td class="small text-nowrap">{{ $r['last_at'] ? local_date($r['last_at'], 'd M, h:i A') : __('Not started') }}</td>
                <td class="text-end">{{ $r['exam_avg'] !== null ? num($r['exam_avg']).'%' : '-' }}@if ($r['exams_taken'])<div class="small text-secondary">{{ __(':n exams', ['n' => num($r['exams_taken'])]) }}</div>@endif</td>
                <td>
                    @if ($r['quiet'])<span class="badge bg-orange-lt">{{ __('No activity in :d days', ['d' => num(\App\Services\TeacherStats::quietDays())]) }}</span>@endif
                    @if ($r['behind'])<span class="badge bg-red-lt">{{ __('Behind the class') }}</span>@endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center text-secondary py-5">{{ $course ? __('No students match.') : __('No course is assigned to you yet.') }}</td></tr>
        @endforelse
        </tbody>
    </table>
    @if ($students->hasPages())<div class="card-footer">{{ $students->links() }}</div>@endif
</div>
<p class="small text-secondary mt-2">{{ __('Figures refresh every 10 minutes.') }}</p>
@endsection
