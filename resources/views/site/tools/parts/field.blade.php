@php
    $k = $f['k'];
    $id = 't-'.$k;
    $label = __($f['label']);
    $optional = ! empty($f['opt']);
@endphp
@switch($f['type'])
    @case('num')
        <div class="tl-field" @if (! empty($f['when'])) data-when="{{ $f['when'] }}" @endif>
            <label for="{{ $id }}">{{ $label }}@if ($optional) <span class="tl-opt">{{ __('optional') }}</span>@endif</label>
            <div class="tl-input">
                <input id="{{ $id }}" class="input" type="text" inputmode="{{ $f['min'] < 0 ? 'text' : 'decimal' }}" autocomplete="off" enterkeyhint="done"
                    data-k="{{ $k }}" data-num data-min="{{ $f['min'] }}" data-max="{{ $f['max'] }}" data-label="{{ $label }}" @if (! $optional) data-req @endif
                    @if (! empty($f['placeholder'])) placeholder="{{ $f['placeholder'] }}" @endif aria-describedby="{{ $id }}-err">
                @if (! empty($f['unitSel']))
                    <select class="select tl-unitsel" data-k="{{ $f['unitSel']['k'] }}" aria-label="{{ __('Unit') }}">
                        @foreach ($f['unitSel']['options'] as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach
                    </select>
                @elseif ($f['unit'] !== '')
                    <span class="tl-unit">{{ __($f['unit']) }}</span>
                @endif
            </div>
            @if (! empty($f['hint']))<p class="tl-hint">{{ __($f['hint']) }}</p>@endif
            <p class="tl-ferr" id="{{ $id }}-err" data-err="{{ $k }}"></p>
        </div>
        @break
    @case('seg')
        <fieldset class="tl-field" @if (! empty($f['when'])) data-when="{{ $f['when'] }}" @endif>
            <legend>{{ $label }}</legend>
            <div class="tl-seg">
                @foreach ($f['options'] as $v => $l)
                    <label class="tl-seg-opt"><input type="radio" name="{{ $k }}" value="{{ $v }}" data-k="{{ $k }}" @checked($loop->first)><span>{{ __($l) }}</span></label>
                @endforeach
            </div>
        </fieldset>
        @break
    @case('sel')
        <div class="tl-field" @if (! empty($f['when'])) data-when="{{ $f['when'] }}" @endif>
            <label for="{{ $id }}">{{ $label }}</label>
            <select id="{{ $id }}" class="select" data-k="{{ $k }}">
                @foreach ($f['options'] as $v => $l)<option value="{{ $v }}">{{ __($l) }}</option>@endforeach
            </select>
        </div>
        @break
    @case('date')
        <div class="tl-field" @if (! empty($f['when'])) data-when="{{ $f['when'] }}" @endif>
            <label for="{{ $id }}">{{ $label }}@if ($optional) <span class="tl-opt">{{ __('optional') }}</span>@endif</label>
            <input id="{{ $id }}" class="input tl-date" type="date" data-k="{{ $k }}" data-date data-label="{{ $label }}" @if (! $optional) data-req @endif aria-describedby="{{ $id }}-err">
            @if (! empty($f['hint']))<p class="tl-hint">{{ __($f['hint']) }}</p>@endif
            <p class="tl-ferr" id="{{ $id }}-err" data-err="{{ $k }}"></p>
        </div>
        @break
    @case('check')
        <label class="tl-check">
            <input type="checkbox" data-k="{{ $k }}" value="{{ $f['points'] }}" @if (isset($f['alt'])) data-alt="{{ $f['alt'] }}" @endif>
            <span class="tl-check-text">{{ $label }}</span>
            @if (isset($f['alt']))
                <span class="tl-pts tl-pa">{{ num($f['points']) }}%</span><span class="tl-pts tl-pc">{{ num($f['alt']) }}%</span>
            @else
                <span class="tl-pts">{{ $f['points'] > 0 ? '+' : '' }}{{ num($f['points']) }}</span>
            @endif
        </label>
        @break
    @case('item')
        <fieldset class="tl-field tl-item">
            <legend>{{ $label }}</legend>
            @if (! empty($f['select']))
                <select class="select" data-k="{{ $k }}" data-score aria-label="{{ $label }}">
                    <option value="">{{ __('Choose a score') }}</option>
                    @foreach ($f['options'] as $v => $l)<option value="{{ $v }}">{{ num($v) }}{{ $l !== '' ? ' '.__($l) : '' }}</option>@endforeach
                </select>
            @elseif (! empty($f['faces']))
                <div class="tl-faces">
                    @foreach ($f['options'] as $v => $l)
                        <label class="tl-face"><input type="radio" name="{{ $k }}" value="{{ $v }}" data-k="{{ $k }}" data-score data-text="{{ __($l) }}">
                            @include('site.tools.parts.face', ['level' => $v])
                            <b>{{ num($v) }}</b><span>{{ __($l) }}</span>
                        </label>
                    @endforeach
                </div>
            @else
                <div class="tl-opts">
                    @foreach ($f['options'] as $v => $l)
                        <label class="tl-opt"><input type="radio" name="{{ $k }}" value="{{ $v }}" data-k="{{ $k }}" data-score data-text="{{ __($l) }}"><span class="tl-pts">{{ num($v) }}</span><span>{{ __($l) }}</span></label>
                    @endforeach
                </div>
            @endif
        </fieldset>
        @break
@endswitch
