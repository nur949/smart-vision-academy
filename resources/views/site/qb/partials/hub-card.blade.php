@php
    $years = $s['first_year'] && $s['latest_year'] && $s['first_year'] !== $s['latest_year']
        ? __(':from to :to', ['from' => num($s['first_year']), 'to' => num($s['latest_year'])])
        : null;
    $setBy = collect($s['by'])->map(fn ($id) => $setters[$id] ?? null)->filter()
        ->map(fn ($i) => $i['short'] ?: (is_bn() ? ($i['name_bn'] ?: $i['name']) : $i['name']))->implode(', ');
    $children = $children ?? [];
@endphp
<article class="qh-card{{ $s['papers'] ? '' : ' is-empty' }}">
    <div class="qh-card-top">
        <h3>@if ($s['papers'])<a href="{{ $href }}" class="qh-stretch">{{ $title }}</a>@else{{ $title }}@endif</h3>
        <span class="qh-n">{{ $s['papers'] ? trans_choice(':n paper|:n papers', $s['papers'], ['n' => num($s['papers'])]) : __('No papers yet') }}</span>
    </div>
    @if ($s['papers'])
        <dl class="qh-figs">
            <div><dt>MCQ</dt><dd>{{ num($s['mcq']) }}</dd></div>
            <div><dt>{{ __('Written') }}</dt><dd>{{ num($s['cq']) }}</dd></div>
            <div><dt>{{ __('Latest exam') }}</dt><dd>{{ $s['latest_date'] ? local_date($s['latest_date']) : ($s['latest_year'] ? num($s['latest_year']) : '-') }}</dd></div>
        </dl>
        @if ($setBy || $years)
            <p class="qh-note">@if ($setBy){{ __('Set by: :names', ['names' => $setBy]) }}@endif @if ($setBy && $years)<span aria-hidden="true">&middot;</span>@endif @if ($years){{ $years }}@endif</p>
        @endif
    @endif
    @if ($children)
        <ul class="qh-sub">
            @foreach ($children as $child)
                <li>
                    @if ($child['papers'])
                        <a href="{{ route('qb.papers', ['category' => $child['slug']]) }}">{{ $catLabel($child) }}</a><em>{{ num($child['papers']) }}</em>
                    @else
                        <span>{{ $catLabel($child) }}</span><em>{{ __('No papers yet') }}</em>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
    @if ($s['papers'])
        <span class="qh-go" aria-hidden="true">{{ __('See papers') }} {!! icon('arrow-right') !!}</span>
    @endif
</article>
