@extends('site.toolref.layout')
@php($studyNote = true)
@section('tool')
<p class="tr-lede">{{ __('Written by Academy teachers in plain words for study and care planning. Each entry gives common causes, what you will see, the outcome to aim for and sample interventions with the reason for each.') }}</p>
<p class="tr-cross no-print">{!! icon('clipboard') !!} <span>{{ __('Turn a diagnosis into a full plan:') }}</span> <a href="{{ route('tools.clinical.show', 'care-plan') }}">{{ __('Nursing care plan builder') }}</a></p>
@forelse ($entries->groupBy('group') as $group => $rows)
    <h2 class="tr-h2">{{ __($group ?: 'Other') }}</h2>
    <div class="tr-acc">
    @foreach ($rows as $r)
        <details class="tr-dx" id="dx-{{ $r->id }}">
            <summary><span><strong>{{ $r->title }}</strong>@if ($r->title_bn)<small class="tr-bn" lang="bn">{{ $r->title_bn }}</small>@endif</span>{!! icon('chevron-down', 'icon tr-caret') !!}</summary>
            <div class="tr-dx-body">
                @if ($r->detail_bn && is_bn())<p lang="bn">{{ $r->detail_bn }}</p>@endif
                @if ($r->value)<p><b>{{ __('Related to:') }}</b> {{ $r->value }}</p>@endif
                @if ($r->lines('detail'))
                    <p class="tr-sub">{{ __('Defining characteristics') }}</p>
                    <ul class="tr-points">@foreach ($r->lines('detail') as $line)<li>{{ $line }}</li>@endforeach</ul>
                @endif
                @if ($r->note)<p><b>{{ __('Expected outcome:') }}</b> {{ $r->note }}</p>@endif
                @if ($r->pairs())
                    <div class="table-wrap"><table class="tr-table">
                        <thead><tr><th>{{ __('Intervention') }}</th><th>{{ __('Rationale') }}</th></tr></thead>
                        <tbody>@foreach ($r->pairs() as $p)<tr><td>{{ $p['label'] }}</td><td>{{ $p['value'] ?? '' }}</td></tr>@endforeach</tbody>
                    </table></div>
                @endif
            </div>
        </details>
    @endforeach
    </div>
@empty
    @include('site.toolref.partials.empty')
@endforelse
@endsection
