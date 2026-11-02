@extends('layouts.admin')
@section('title', 'Teacher analytics')
@section('pretitle', 'Teachers')

@section('content')
<div class="card">
    <div class="card-body border-bottom py-3 d-flex flex-wrap gap-2 align-items-center">
        <form method="GET">
            <select name="month" class="form-select w-auto" data-autosubmit aria-label="Month">
                @foreach ($months as $k => $label)<option value="{{ $k }}" @selected($month->format('Y-m') === $k)>{{ $label }}</option>@endforeach
            </select>
        </form>
        <span class="small text-secondary ms-auto">Classes, new enrollments, uploads, replies and payouts are for the chosen month. Students and rating are current.</span>
    </div>
    <table class="table card-table table-vcenter">
        <thead>
            <tr>
                <th>Teacher</th><th class="text-end">Courses</th><th class="text-end">Active students</th><th class="text-end">New enrollments</th>
                <th class="text-end">Live classes</th><th class="text-end">Uploads</th><th class="text-end">Replies</th><th class="text-end">Rating</th><th class="text-end">Payout</th>
            </tr>
        </thead>
        <tbody>
        @forelse ($rows as $r)
            <tr>
                <td><div class="fw-medium">{{ $r['name'] }}</div><div class="small text-secondary">{{ $r['designation'] }}</div></td>
                <td class="text-end">{{ $r['courses'] }}</td>
                <td class="text-end">{{ $r['students'] }}</td>
                <td class="text-end">{{ $r['new_enrollments'] }}</td>
                <td class="text-end">{{ $r['classes'] }}</td>
                <td class="text-end">{{ $r['uploads'] }}</td>
                <td class="text-end">{{ $r['replies'] }}</td>
                <td class="text-end">{{ $r['rating'] !== null ? $r['rating'].' ('.$r['reviews'].')' : '-' }}</td>
                <td class="text-end text-nowrap">{{ $r['payout'] ? money($r['payout']) : '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="9" class="text-center text-secondary py-5">No instructors yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<p class="small text-secondary mt-2">Figures refresh every 10 minutes.</p>
@endsection
