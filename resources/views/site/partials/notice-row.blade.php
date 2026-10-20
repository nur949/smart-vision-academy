@php $n = $notice; $d = $n->publishedAt(); @endphp
<a href="{{ route('notices.show', $n->slug) }}" class="notice-row">
    <span class="notice-date"><strong>{{ $d?->format('d') }}</strong><span>{{ $d?->format('M') }}</span></span>
    <span>
        <span class="chips">
            <span class="tag tag-teal">{{ $n->categoryLabel() }}</span>
            @if ($n->is_pinned)<span class="tag tag-dark">{!! icon('pin') !!} Pinned</span>@endif
            @if ($n->isNew())<span class="tag tag-orange">New</span>@endif
            <span class="tag {{ $n->expires_at && $n->expires_at->isPast() ? 'tag-dark' : 'tag-blue' }}">{{ $n->expires_at && $n->expires_at->isPast() ? 'Expired' : 'Active' }}</span>
            @if ($n->branch)<span class="tag">{{ $n->branch->label() }}</span>@endif
            @if ($n->course)<span class="tag">{{ \Illuminate\Support\Str::limit($n->course->title, 30) }}</span>@endif
            @if ($n->attachment)<span class="tag">{!! icon('file-text') !!} Attachment</span>@endif
        </span>
        <h3>{{ $n->title }}</h3>
    </span>
    <span class="arrow">{!! icon('arrow-right') !!}</span>
</a>
