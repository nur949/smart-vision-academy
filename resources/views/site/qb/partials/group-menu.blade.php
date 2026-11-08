{{-- The six exam groups (four from the client's table, then Post Basic and MSN / MPH) as tabs (an accordion on phones); each panel lists the group's categories with paper counts. --}}
@php
    $menu = [];
    foreach ($overview['groups'] as $group => $g) {
        $menu[] = ['key' => $group, 'label' => \App\Models\QbCategory::groupLabel($group), 'icon' => $groupIcons[$group] ?? 'clipboard', 'total' => $g['papers'],
            'all' => route('qb.papers', ['group' => $group]),
            'items' => collect($g['cards'])->map(fn ($c) => ['label' => $catLabel($c), 'n' => $c['papers'], 'href' => route('qb.papers', ['category' => $c['slug']])])->all()];
    }
    foreach ($overview['programmes'] as $slug => $prog) {
        $menu[] = ['key' => $slug, 'label' => $programmeNames[$slug] ?? $slug, 'icon' => $slug === 'mph-msn' ? 'stethoscope' : 'layers', 'total' => $prog['papers'],
            'all' => route('qb.papers', ['programme' => $prog['id']]),
            'items' => collect($prog['cats'] ?? [])->map(fn ($c) => ['label' => $catLabel($c), 'n' => $c['papers'], 'href' => route('qb.papers', ['category' => $c['slug'], 'programme' => $prog['id']])])->all()];
    }
@endphp
<nav class="qh-gm" aria-label="{{ __('Exam groups') }}" x-data="qhGroupMenu">
    <div class="qh-gm-list" role="tablist" @keydown="onKey">
        @foreach ($menu as $m)
            @php $on = $loop->first; @endphp
            <div class="qh-gm-item" role="presentation">
                <button type="button" class="qh-gm-tab" role="tab" id="qh-gm-t-{{ $m['key'] }}" aria-controls="qh-gm-p-{{ $m['key'] }}" aria-selected="{{ $on ? 'true' : 'false' }}" aria-expanded="{{ $on ? 'true' : 'false' }}" tabindex="{{ $on ? '0' : '-1' }}" @click="select">
                    {!! icon($m['icon']) !!}<span>{{ $m['label'] }}</span><em>{{ num($m['total']) }}</em>{!! icon('chevron-down', 'icon qh-gm-chev') !!}
                </button>
                <div class="qh-gm-panel" role="tabpanel" id="qh-gm-p-{{ $m['key'] }}" aria-labelledby="qh-gm-t-{{ $m['key'] }}" @unless ($on) hidden @endunless>
                    @if ($m['items'])
                        <ul>
                            @foreach ($m['items'] as $item)
                                <li><a href="{{ $item['href'] }}" class="{{ $item['n'] ? '' : 'is-empty' }}"><span>{{ $item['label'] }}</span><em>{{ num($item['n']) }}</em></a></li>
                            @endforeach
                        </ul>
                    @else
                        {{-- A group with papers but no categories of its own (MSN / MPH) says so instead of "no papers". --}}
                        <p class="qh-gm-none">{{ $m['total'] ? __('This programme has no separate categories; its papers are in one list.') : __('No papers yet') }}</p>
                    @endif
                    @if ($m['total'])<a href="{{ $m['all'] }}" class="qh-gm-all">{{ __('All papers') }} {!! icon('arrow-right') !!}</a>@endif
                </div>
            </div>
        @endforeach
    </div>
</nav>
