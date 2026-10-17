<article class="card">
    <a href="{{ route('trainings.show', $t->slug) }}" class="card-media">@if ($t->image)<img src="{{ media($t->image) }}" alt="{{ $t->title }}" loading="lazy">@else{!! icon('award', 'icon art-icon') !!}@endif</a>
    <div class="card-body">
        <div class="chips">
            <span class="tag tag-blue">{{ \App\Models\Taxonomy::COURSE_MODES[$t->mode] ?? 'Offline' }}</span>
            @if ($t->starts_at)<span class="tag tag-teal">{!! icon('calendar') !!} {{ dhaka_time($t->starts_at, 'd M Y') }}</span>@endif
        </div>
        <h3><a href="{{ route('trainings.show', $t->slug) }}">{{ $t->title }}</a></h3>
        <p>{{ \Illuminate\Support\Str::limit($t->excerpt, 100) }}</p>
        <div class="course-foot">
            <div class="price">@if ((float) $t->fee > 0)<strong>{{ money($t->fee) }}</strong>@else<strong class="free">Free</strong>@endif</div>
            <a href="{{ route('trainings.show', $t->slug) }}" class="btn btn-sm btn-ghost">{{ $t->isOpen() ? 'Register' : 'Details' }} {!! icon('arrow-right') !!}</a>
        </div>
    </div>
</article>
