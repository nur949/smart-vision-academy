{{-- Basket summary shared by the builder and My papers: count against the paper limit. --}}
@php $count = count($basket); @endphp
<div class="eq-bar" data-eqb-bar data-limit="{{ $limit }}">
    <div class="eq-bar-count">
        <span class="eq-bar-ic">{!! icon('clipboard') !!}</span>
        <div>
            <strong><span data-eqb-count>{{ num($count) }}</span> {{ __('questions in your basket') }}</strong>
            <small>
                @if ($isPro){{ __('Smart Vision Pro: no limit on paper size.') }}@else{{ __('Free papers take up to :n questions.', ['n' => num($limit)]) }} <a href="{{ route('exampro.subscribe') }}">{{ __('Get Pro') }}</a>@endif
            </small>
        </div>
    </div>
    @unless ($isPro)<div class="eq-meter" aria-hidden="true"><span data-eqb-meter style="width: {{ min(100, round($count / max(1, $limit) * 100)) }}%"></span></div>@endunless
    <a href="{{ route('student.eqb.basket') }}" class="tbtn tbtn-red eq-bar-go">{!! icon('file-text') !!} {{ __('Build paper') }}</a>
</div>
