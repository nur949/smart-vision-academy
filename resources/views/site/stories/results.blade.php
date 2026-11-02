@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Our success in numbers'))
@section('description', __('Year-wise exam results of Smart Vision Academy students: appeared, passed and pass rate.'))
@include('site.stories.partials.assets')
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Success stories' => route('stories.index'), 'Results' => null], 'title' => 'Our success in numbers', 'text' => 'Exam results of our students, year by year, as published by the Academy.'])
<section class="page-body"><div class="container">
@include('site.stories.partials.subnav')

@if ($rows->isEmpty())
    <div class="empty st-empty">
        {!! icon('bar-chart') !!}
        <h3>{{ __('Results will be published here') }}</h3>
        <p>{{ __('The Academy adds each year\'s numbers once the official results are out. Until then, meet the students who already passed.') }}</p>
        <a href="{{ route('stories.success') }}" class="btn btn-primary">{{ __('See the success gallery') }}</a>
    </div>
@else
    <dl class="st-totals">
        <div><dt>{{ __('Sat the exams') }}</dt><dd>{{ num(number_format($totals['appeared'])) }}</dd></div>
        <div><dt>{{ __('Passed') }}</dt><dd>{{ num(number_format($totals['passed'])) }}</dd></div>
        <div><dt>{{ __('Overall pass rate') }}</dt><dd>{{ $totals['rate'] !== null ? num($totals['rate']).'%' : '-' }}</dd></div>
        @if ($totals['govt'])<div><dt>{{ __('Government jobs') }}</dt><dd>{{ num(number_format($totals['govt'])) }}</dd></div>@endif
    </dl>

    <div class="st-charts">
        <figure class="st-chart">
            <figcaption>{{ __('Pass rate by year') }}</figcaption>
            <svg viewBox="0 0 {{ $rateChart['w'] }} {{ $rateChart['h'] }}" role="img" aria-label="{{ __('Pass rate by year') }}">
                @foreach ($rateChart['grid'] as $g)
                    <line x1="{{ $rateChart['left'] }}" x2="{{ $rateChart['right'] }}" y1="{{ $g['y'] }}" y2="{{ $g['y'] }}" class="{{ $g['v'] === 0 ? 'st-axis' : 'st-gridline' }}"/>
                    <text x="{{ $rateChart['left'] - 8 }}" y="{{ $g['y'] + 4 }}" text-anchor="end" class="st-tick">{{ num($g['v']) }}%</text>
                @endforeach
                @foreach ($rateChart['bars'] as $b)
                    <g class="st-mark">
                        <title>{{ num($b['year']) }}: {{ num($b['rate']) }}% ({{ num($b['passed']) }} / {{ num($b['appeared']) }})</title>
                        <rect x="{{ $b['x'] - 6 }}" y="{{ $rateChart['grid'][4]['y'] }}" width="{{ $b['w'] + 12 }}" height="{{ $rateChart['base'] - $rateChart['grid'][4]['y'] }}" class="st-hit"/>
                        @if ($b['path'])<path d="{{ $b['path'] }}" class="st-c-passed"/>@endif
                        <text x="{{ $b['cx'] }}" y="{{ $b['top'] - 6 }}" text-anchor="middle" class="st-val">{{ num($b['rate']) }}%</text>
                        <text x="{{ $b['cx'] }}" y="{{ $rateChart['base'] + 20 }}" text-anchor="middle" class="st-tick">{{ num($b['year']) }}</text>
                    </g>
                @endforeach
            </svg>
        </figure>

        <figure class="st-chart">
            <figcaption>{{ __('Appeared and passed by year') }}</figcaption>
            <ul class="st-legend">
                <li><i class="st-c-appeared"></i>{{ __('Appeared') }}</li>
                <li><i class="st-c-passed"></i>{{ __('Passed') }}</li>
            </ul>
            <svg viewBox="0 0 {{ $countChart['w'] }} {{ $countChart['h'] }}" role="img" aria-label="{{ __('Appeared and passed by year') }}">
                @foreach ($countChart['grid'] as $g)
                    <line x1="{{ $countChart['left'] }}" x2="{{ $countChart['right'] }}" y1="{{ $g['y'] }}" y2="{{ $g['y'] }}" class="{{ $loop->first ? 'st-axis' : 'st-gridline' }}"/>
                    <text x="{{ $countChart['left'] - 8 }}" y="{{ $g['y'] + 4 }}" text-anchor="end" class="st-tick">{{ num($g['v']) }}</text>
                @endforeach
                @foreach ($countChart['groups'] as $gr)
                    <g class="st-mark">
                        <title>{{ num($gr['year']) }}: {{ __('Appeared') }} {{ num($gr['appeared']) }}, {{ __('Passed') }} {{ num($gr['passed']) }}</title>
                        <rect x="{{ $gr['slot_x'] }}" y="{{ $countChart['top'] }}" width="{{ $gr['slot_w'] }}" height="{{ $countChart['base'] - $countChart['top'] }}" class="st-hit"/>
                        @if ($gr['appeared'])<path d="{{ $gr['appeared'] }}" class="st-c-appeared"/>@endif
                        @if ($gr['passed'])<path d="{{ $gr['passed'] }}" class="st-c-passed"/>@endif
                        <text x="{{ $gr['passed_cx'] }}" y="{{ $gr['passed_top'] - 6 }}" text-anchor="middle" class="st-val">{{ num($gr['passed']) }}</text>
                        <text x="{{ $gr['cx'] }}" y="{{ $countChart['base'] + 20 }}" text-anchor="middle" class="st-tick">{{ num($gr['year']) }}</text>
                    </g>
                @endforeach
            </svg>
        </figure>
    </div>

    <h2 class="st-h2">{{ __('Year-wise results') }}</h2>
    <div class="st-table-wrap">
        <table class="st-table">
            <thead><tr>
                <th scope="col">{{ __('Year') }}</th><th scope="col">{{ __('Exam') }}</th>
                <th scope="col" class="num">{{ __('Appeared') }}</th><th scope="col" class="num">{{ __('Passed') }}</th>
                <th scope="col" class="num">{{ __('Pass rate') }}</th><th scope="col" class="num">{{ __('Govt jobs') }}</th>
                <th scope="col" class="num">{{ __('Top 10 merit') }}</th><th scope="col">{{ __('Note') }}</th>
            </tr></thead>
            <tbody>
                @foreach ($rows as $r)
                    <tr>
                        <td data-label="{{ __('Year') }}">{{ num($r->year) }}</td>
                        <td data-label="{{ __('Exam') }}">{{ __($r->examLabel()) }}</td>
                        <td data-label="{{ __('Appeared') }}" class="num">{{ num(number_format($r->appeared)) }}</td>
                        <td data-label="{{ __('Passed') }}" class="num">{{ num(number_format($r->passed)) }}</td>
                        <td data-label="{{ __('Pass rate') }}" class="num">{{ $r->passRate() !== null ? num($r->passRate()).'%' : '-' }}</td>
                        <td data-label="{{ __('Govt jobs') }}" class="num">{{ $r->govt_job_count !== null ? num($r->govt_job_count) : '-' }}</td>
                        <td data-label="{{ __('Top 10 merit') }}" class="num">{{ $r->merit_top10 !== null ? num($r->merit_top10) : '-' }}</td>
                        <td data-label="{{ __('Note') }}" class="st-note">{{ $r->note }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot><tr>
                <th scope="row" colspan="2">{{ __('Total') }}</th>
                <td class="num" data-label="{{ __('Appeared') }}">{{ num(number_format($totals['appeared'])) }}</td>
                <td class="num" data-label="{{ __('Passed') }}">{{ num(number_format($totals['passed'])) }}</td>
                <td class="num" data-label="{{ __('Pass rate') }}">{{ $totals['rate'] !== null ? num($totals['rate']).'%' : '-' }}</td>
                <td class="num" data-label="{{ __('Govt jobs') }}">{{ num($totals['govt']) }}</td>
                <td class="num" data-label="{{ __('Top 10 merit') }}">{{ num($totals['merit']) }}</td>
                <td></td>
            </tr></tfoot>
        </table>
    </div>
@endif
</div></section>
@endsection
