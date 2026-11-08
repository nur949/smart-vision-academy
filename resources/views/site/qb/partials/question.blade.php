@php
    $q = $question;
    $num = $q->pivot->number ?? ($number ?? null);
    $isBookmarked = in_array($q->id, $bookmarks ?? [], true);
    $isRead = in_array($q->id, $reads ?? [], true);
    $letters = is_bn() ? \App\Models\Question::LETTERS_BN : \App\Models\Question::LETTERS;
    $sourceList = isset($sources) ? ($sources[$q->id] ?? collect()) : ($q->relationLoaded('papers') ? $q->papers : collect());
    // Answers are fetched on demand so they never sit in the page source.
    $answerUrl = route('qb.answer', ['question' => $q] + (isset($paper) ? ['paper' => $paper->slug] : []));
    $marks = $q->pivot->marks ?? $q->marks;
    // Tapping an option checks it on the spot, unless answers for this paper are held back.
    $canPick = $q->isMcq() && ! ($answersHidden ?? false);
    $pickUrl = route('qb.fast.answer', ['question' => $q] + (isset($paper) ? ['paper' => $paper->slug] : []));
    // E-Question Builder: null hides the Add to paper control (guest, or the feature is off).
    $inBasket = auth()->check() && Route::has('student.eqb.basket.toggle') && \App\Services\Eqb::enabled() ? in_array($q->id, \App\Services\Eqb::basketIds(auth()->user()), true) : null;
@endphp
@if ($inBasket !== null)@include('student.eqb.partials.qb-assets')@endif
<article class="qb-q {{ $isRead ? 'is-read' : '' }}" id="q{{ $q->id }}" data-qid="{{ $q->id }}" @if ($canPick) data-pick-url="{{ $pickUrl }}" @endif>
    <div class="qb-q-head">
        <span class="qb-q-no">{{ $num ? num(str_pad((string) $num, 2, '0', STR_PAD_LEFT)) : '' }}</span>
        <div class="qb-q-text">
            <p>{{ $q->question }}</p>
            @if ($q->fact_date)<span class="qb-q-date">{{ __('Information as of :d', ['d' => local_date($q->fact_date, 'd M Y')]) }}</span>@endif
            @if ($q->image)<img src="{{ media($q->image) }}" alt="" loading="lazy" class="qb-q-img">@endif
        </div>
        @if (! $q->isMcq() && (float) $marks > 0)<span class="qb-q-marks">{{ __(':n marks', ['n' => num((float) $marks)]) }}</span>@endif
        <span class="qb-origin qb-origin-{{ $q->origin }}">{{ __($q->originLabel()) }}</span>
    </div>

    @if ($q->isMcq() && $q->options)
        <ol class="qb-opts">
            @foreach ($q->options as $i => $opt)
                @if ($canPick)
                    <li class="qb-opt-li"><button type="button" class="qb-opt" data-opt="{{ $i }}" data-pick><b>{{ $letters[$i] ?? ($i + 1) }}.</b> <span>{{ $opt }}</span></button></li>
                @else
                    <li class="qb-opt" data-opt="{{ $i }}"><b>{{ $letters[$i] ?? ($i + 1) }}.</b> <span>{{ $opt }}</span></li>
                @endif
            @endforeach
        </ol>
        @if ($canPick)<div class="qb-pick-fb" hidden aria-live="polite"></div>@endif
    @endif

    <div class="qb-q-foot">
        <div class="qb-q-tools">
            @unless ($answersHidden ?? false)<button type="button" class="qb-tool qb-show" data-show-answer>{!! icon('eye') !!} <span>{{ __('Show answer') }}</span></button>@endunless
            @auth
                <button type="button" class="qb-tool qb-read-btn {{ $isRead ? 'on' : '' }}" data-read="{{ route('qb.read', $q) }}">{!! icon('check-circle') !!} <span>{{ $isRead ? __('Read') : __('Mark read') }}</span></button>
                <button type="button" class="qb-tool qb-bm {{ $isBookmarked ? 'on' : '' }}" data-bookmark="{{ route('qb.bookmark', $q) }}" aria-label="{{ __('Bookmark') }}">{!! icon('star') !!}</button>
                @if ($inBasket !== null)<button type="button" class="qb-tool qb-eqb {{ $inBasket ? 'on' : '' }}" data-eqb-toggle="{{ route('student.eqb.basket.toggle', $q) }}" aria-pressed="{{ $inBasket ? 'true' : 'false' }}" data-label-add="{{ __('Add to paper') }}" data-label-added="{{ __('In paper') }}">{!! icon('clipboard') !!} <span data-eqb-label>{{ $inBasket ? __('In paper') : __('Add to paper') }}</span></button>@endif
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

    @unless ($answersHidden ?? false)
        <div class="qb-answer" hidden data-answer-url="{{ $answerUrl }}" aria-live="polite">
            <p class="qb-ans-line" hidden>{!! icon('check-circle') !!} <span data-a-label></span>: <b data-a-text></b></p>
            <div data-a-body></div>
        </div>
    @endunless
</article>
