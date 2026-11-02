@php $n = $notice; $d = $n->publishedAt(); @endphp
<a href="{{ route('notices.show', $n->slug) }}" class="notice-row">
    <span class="notice-date"><strong>{{ $d ? local_date($d, 'd') : '' }}</strong><span>{{ $d ? local_date($d, 'M') : '' }}</span></span>
    <span>
        <span class="chips">
            <span class="tag tag-teal">{{ __($n->categoryLabel()) }}</span>
            @if ($n->is_pinned)<span class="tag tag-dark">{!! icon('pin') !!} {{ __('Pinned') }}</span>@endif
            @if ($n->isNew())<span class="tag tag-orange">{{ __('New') }}</span>@endif
            <span class="tag {{ $n->expires_at && $n->expires_at->isPast() ? 'tag-dark' : 'tag-blue' }}">{{ $n->expires_at && $n->expires_at->isPast() ? __('Expired') : __('Active') }}</span>
            @if ($n->branch)<span class="tag">{{ $n->branch->label() }}</span>@endif
            @if ($n->course)<span class="tag">{{ \Illuminate\Support\Str::limit($n->course->label(), 30) }}</span>@endif
            @if ($n->attachment)<span class="tag">{!! icon('file-text') !!} {{ __('Attachment') }}</span>@endif
        </span>
        <h3>{{ $n->title }}</h3>
    </span>
    <span class="arrow">{!! icon('arrow-right') !!}</span>
</a>
