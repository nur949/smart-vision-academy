<ul>
    @foreach ($topics as $t => $n)
        @php $t = (string) $t; $on = $topic === $t; @endphp
        <li data-item>
            <a href="{{ request()->fullUrlWithQuery(['topic' => $t, 'page' => null]) }}" class="{{ $on ? 'active' : '' }}" @if ($on) aria-current="true" @endif><span>{{ $t }}</span><em>{{ num($n) }}</em></a>
            @if ($type === 'mcq')<a href="{{ route('qb.fast.run', ['subject' => $subject->id, 'topic' => $t]) }}" class="qx-topic-go" aria-label="{{ __('Practice :topic', ['topic' => $t]) }}">{!! icon('play') !!}</a>@endif
        </li>
    @endforeach
</ul>
