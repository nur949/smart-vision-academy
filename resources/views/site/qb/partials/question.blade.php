@php
    $q = $question;
    $num = $q->pivot->number ?? ($number ?? null);
    $isBookmarked = in_array($q->id, $bookmarks ?? [], true);
    $isRead = in_array($q->id, $reads ?? [], true);
    $letters = is_bn() ? \App\Models\Question::LETTERS_BN : \App\Models\Question::LETTERS;
    $sourceList = isset($sources) ? ($sources[$q->id] ?? collect()) : ($q->relationLoaded('papers') ? $q->papers : collect());
@endphp
<article class="qb-q {{ $isRead ? 'is-read' : '' }}" id="q{{ $q->id }}" data-qid="{{ $q->id }}">
    <div class="qb-q-head">
        <span class="qb-q-no">{{ $num ? num(str_pad((string) $num, 2, '0', STR_PAD_LEFT)) : '' }}</span>
        <div class="qb-q-text">
            <p>{{ $q->question }}</p>
            @if ($q->image)<img src="{{ media($q->image) }}" alt="" loading="lazy" class="qb-q-img">@endif
        </div>
        <span class="qb-origin qb-origin-{{ $q->origin }}">{{ __($q->originLabel()) }}</span>
    </div>

    @if ($q->isMcq() && $q->options)
        <ol class="qb-opts">
            @foreach ($q->options as $i => $opt)
                <li class="qb-opt" data-correct="{{ $i === (int) $q->correct_option ? '1' : '0' }}"><b>{{ $letters[$i] ?? ($i + 1) }}.</b> <span>{{ $opt }}</span></li>
            @endforeach
        </ol>
    @endif

    <div class="qb-q-foot">
        <div class="qb-q-tools">
            <button type="button" class="qb-tool qb-show" data-show-answer>{!! icon('eye') !!} <span>{{ __('Show answer') }}</span></button>
            @auth
                <button type="button" class="qb-tool qb-read-btn {{ $isRead ? 'on' : '' }}" data-read="{{ route('qb.read', $q) }}">{!! icon('check-circle') !!} <span>{{ $isRead ? __('Read') : __('Mark read') }}</span></button>
                <button type="button" class="qb-tool qb-bm {{ $isBookmarked ? 'on' : '' }}" data-bookmark="{{ route('qb.bookmark', $q) }}" aria-label="{{ __('Bookmark') }}">{!! icon('star') !!}</button>
            @endauth
            <button type="button" class="qb-tool" data-report="{{ route('qb.report', $q) }}" aria-label="{{ __('Report an error') }}">{!! icon('flag') !!}</button>
        </div>
        @if ($sourceList->isNotEmpty())
            <div class="qb-sources">{!! icon('history') !!} {{ __('Also in:') }}
                @foreach ($sourceList->take(4) as $src)<a href="{{ route('qb.paper', $src->slug) }}">{{ $src->year ?: \Illuminate\Support\Str::limit($src->title_en ?: $src->title, 28) }}</a>@endforeach
                @if ($sourceList->count() > 4)<span>+{{ num($sourceList->count() - 4) }}</span>@endif
            </div>
        @endif
    </div>

    <div class="qb-answer" hidden>
        @if ($q->isMcq())
            <p class="qb-ans-line">{!! icon('check-circle') !!} {{ __('Correct answer') }}: <b>{{ ($letters[(int) $q->correct_option] ?? '') }}. {{ $q->options[(int) $q->correct_option] ?? '' }}</b></p>
        @else
            @if ($q->model_answer)<div class="qb-model"><strong>{{ __('Model answer') }}</strong><p>{!! nl2br(e($q->model_answer)) !!}</p></div>@endif
            @if ($q->answer_guidance)<div class="qb-guide"><strong>{{ __('How to write the answer') }}</strong><p>{{ $q->answer_guidance }}</p></div>@endif
        @endif
        @if ($q->explanation)<div class="qb-expl"><strong>{{ __('Explanation') }}</strong><p>{{ $q->explanation }}</p></div>@endif
        @if ($q->fact_date)<p class="qb-factdate">{{ __('Information as of :d', ['d' => local_date($q->fact_date, 'd M Y')]) }}</p>@endif
        @if ($q->origin !== 'previous')<p class="qb-note">{{ $q->origin === 'reconstructed' ? __('Reconstructed from memory; wording may differ from the original.') : __('Model question prepared for practice, not a verified past question.') }}</p>@endif
    </div>
</article>
