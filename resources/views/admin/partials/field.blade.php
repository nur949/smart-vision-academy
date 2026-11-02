@php
    /** @var string $name @var array $field @var mixed $value @var bool $locked */
    $type = $field['type'];
    $id = 'f_'.$name;
    $locked = ($locked ?? false) || (! empty($field['lock_existing']) && isset($item) && $item->exists);
    $value = old($name, $value);
@endphp
<div class="mb-3">
    @if ($type === 'toggle')
        <label class="form-check form-switch">
            <input type="hidden" name="{{ $name }}" value="0">
            <input class="form-check-input" type="checkbox" name="{{ $name }}" value="1" id="{{ $id }}" @checked($value)>
            <span class="form-check-label">{{ $field['label'] }}</span>
        </label>
    @elseif ($type === 'info')
        <div class="form-label mb-1">{{ $field['label'] }}</div>
        @if (! empty($field['proof']) && $value)
            <a href="{{ route('admin.file', ['path' => $value]) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary">{!! icon('eye') !!} Open file</a>
        @else
            <div class="text-secondary">{{ $value ?: '-' }}</div>
        @endif
    @else
        <label class="form-label" for="{{ $id }}">{{ $field['label'] }}@if (str_contains($field['rules'] ?? '', 'required'))<span class="text-danger"> *</span>@endif</label>

        @switch($type)
            @case('virtual')
                <textarea class="form-control" id="{{ $id }}" name="{{ $name }}" rows="2" placeholder="Optional note saved to the history"></textarea>
                @break

            @case('textarea')
                <textarea class="form-control" id="{{ $id }}" name="{{ $name }}" rows="{{ $field['rows'] ?? 3 }}">{{ $value }}</textarea>
                @break

            @case('richtext')
                <input type="hidden" name="{{ $name }}" id="{{ $id }}" value="{{ $value }}">
                <div data-richtext="{{ $id }}"></div>
                @break

            @case('money')
            @case('decimal')
                <div class="input-group">
                    @if ($type === 'money')<span class="input-group-text">{{ setting('currency_symbol', 'Tk') }}</span>@endif
                    <input type="number" step="0.01" min="0" class="form-control" id="{{ $id }}" name="{{ $name }}" value="{{ $value !== null && $value !== '' ? (float) $value : '' }}">
                </div>
                @break

            @case('code_upper')
                <input type="text" class="form-control text-uppercase font-monospace" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}">
                @break

            @case('number')
                <input type="number" class="form-control" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" @readonly($locked)>
                @break

            @case('email')
            @case('url')
                <input type="{{ $type === 'url' ? 'text' : 'email' }}" class="form-control" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" @if ($type === 'url') placeholder="https://" @endif>
                @break

            @case('color')
                <input type="color" class="form-control form-control-color" id="{{ $id }}" name="{{ $name }}" value="{{ $value ?: '#0f766e' }}">
                @break

            @case('date')
                <input type="date" class="form-control" id="{{ $id }}" name="{{ $name }}" value="{{ $value ? \Illuminate\Support\Carbon::parse($value)->format('Y-m-d') : '' }}">
                @break

            @case('datetime')
                <input type="datetime-local" class="form-control" id="{{ $id }}" name="{{ $name }}" value="{{ $value ? \Illuminate\Support\Carbon::parse($value)->timezone('Asia/Dhaka')->format('Y-m-d\TH:i') : '' }}">
                @break

            @case('slug')
                <div class="input-group">
                    <span class="input-group-text text-secondary small">/</span>
                    <input type="text" class="form-control" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" data-slug-source="{{ $field['source'] }}" @readonly($locked) placeholder="Generated automatically">
                </div>
                @break

            @case('select')
                <select class="form-select" id="{{ $id }}" name="{{ $name }}" @disabled($locked)>
                    @foreach ($field['options'] as $val => $label)
                        <option value="{{ $val }}" @selected((string) $value === (string) $val)>{{ $label }}</option>
                    @endforeach
                </select>
                @break

            @case('belongs')
                @php
                    $q = $field['model']::query()->orderBy($field['order_by'] ?? 'id');
                    if (! empty($field['scope'])) { $q->where($field['scope'][0], $field['scope'][1]); }
                    if (! empty($field['self']) && isset($item) && $item->exists) { $q->where('id', '!=', $item->id); }
                    if (method_exists($field['model'], 'scopeForStaff')) { $q->forStaff(auth()->user()); }
                    $opts = $q->limit(2000)->get()->mapWithKeys(fn ($m) => [$m->id => $m->{$field['display']}]);
                @endphp
                <select class="form-select" id="{{ $id }}" name="{{ $name }}">
                    <option value="">None</option>
                    @foreach ($opts as $val => $label)
                        <option value="{{ $val }}" @selected((string) $value === (string) $val)>{{ $label }}</option>
                    @endforeach
                </select>
                @break

            @case('multiselect')
                @php
                    $q = $field['model']::query()->orderBy($field['order_by'] ?? 'id');
                    if (! empty($field['scope'])) { $q->where($field['scope'][0], $field['scope'][1]); }
                    $opts = $q->limit(2000)->get()->mapWithKeys(fn ($m) => [$m->id => $m->{$field['display']}]);
                    $selected = (isset($item) && $item->exists) ? $item->{$field['relation'] ?? $name}->pluck('id')->map(fn ($v) => (string) $v)->all() : [];
                @endphp
                <select class="form-select" id="{{ $id }}" name="{{ $name }}[]" multiple size="8">
                    @foreach ($opts as $val => $label)
                        <option value="{{ $val }}" @selected(in_array((string) $val, $selected, true))>{{ $label }}</option>
                    @endforeach
                </select>
                <div class="form-hint">Hold Ctrl or Cmd to select several.</div>
                @break

            @case('icon')
                <div class="icon-picker">
                    <input type="radio" name="{{ $name }}" value="" id="{{ $id }}_none" @checked(! $value)>
                    <label for="{{ $id }}_none" title="None" class="small text-secondary">None</label>
                    @foreach (\App\Support\Icon::options() as $key => $label)
                        <input type="radio" name="{{ $name }}" value="{{ $key }}" id="{{ $id }}_{{ $key }}" @checked($value === $key)>
                        <label for="{{ $id }}_{{ $key }}" title="{{ $label }}">{!! icon($key) !!}</label>
                    @endforeach
                </div>
                @break

            @case('image')
                <div class="image-field">
                    <img src="{{ media($value) }}" id="{{ $id }}_preview" class="preview {{ $value ? '' : 'd-none' }}" alt="">
                    <div class="flex-fill">
                        <input type="file" class="form-control" id="{{ $id }}" name="{{ $name }}" accept="image/*" data-preview="{{ $id }}_preview">
                        @if ($value)
                            <label class="form-check mt-2 mb-0">
                                <input type="checkbox" class="form-check-input" name="remove_{{ $name }}" value="1">
                                <span class="form-check-label small text-secondary">Remove current image</span>
                            </label>
                        @endif
                    </div>
                </div>
                @break

            @case('video')
                @if ($value)
                    <video src="{{ media($value) }}" class="mb-2 w-100 rounded" style="max-width:360px" muted playsinline preload="metadata" controls></video>
                @endif
                <input type="file" class="form-control" id="{{ $id }}" name="{{ $name }}" accept="video/mp4,video/webm">
                @if ($value)
                    <label class="form-check mt-2 mb-0"><input type="checkbox" class="form-check-input" name="remove_{{ $name }}" value="1"><span class="form-check-label small text-secondary">Remove current video</span></label>
                @endif
                @break

            @case('file')
                <input type="file" class="form-control" id="{{ $id }}" name="{{ $name }}" accept="{{ ! empty($field['mimes']) ? '.'.str_replace(',', ',.', $field['mimes']) : '' }}">
                @if ($value)
                    <div class="d-flex gap-3 align-items-center mt-2 small">
                        <a href="{{ str_starts_with($value, 'private/') ? route('admin.file', ['path' => $value]) : media($value) }}" target="_blank" rel="noopener">{!! icon('file-text') !!} {{ basename($value) }}</a>
                        <label class="form-check m-0"><input type="checkbox" class="form-check-input" name="remove_{{ $name }}" value="1"><span class="form-check-label text-secondary">Remove</span></label>
                    </div>
                @endif
                @break

            @case('list')
                <textarea class="form-control" id="{{ $id }}" name="{{ $name }}" rows="{{ $field['rows'] ?? 5 }}">{{ is_array($value) ? implode("\n", $value) : $value }}</textarea>
                @break

            @case('keyvalue')
                @php $pairs = is_array($value) ? $value : []; if (! $pairs) { $pairs = [['label' => '', 'value' => '']]; } @endphp
                <div data-kv="{{ $name }}" data-kv-key="{{ $field['key_label'] ?? 'Label' }}" data-kv-value="{{ $field['value_label'] ?? 'Value' }}">
                    <div data-kv-rows>
                        @foreach ($pairs as $pair)
                            <div class="kv-row">
                                <input class="form-control" name="{{ $name }}_keys[]" value="{{ $pair['label'] ?? '' }}" placeholder="{{ $field['key_label'] ?? 'Label' }}">
                                <input class="form-control" name="{{ $name }}_values[]" value="{{ $pair['value'] ?? '' }}" placeholder="{{ $field['value_label'] ?? 'Value' }}">
                                <button type="button" class="btn btn-outline-danger btn-icon" data-kv-remove aria-label="Remove">&times;</button>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-kv-add>{!! icon('plus') !!} Add row</button>
                </div>
                @break

            @default
                @if (! empty($field['secret']))
                    <input type="password" class="form-control" id="{{ $id }}" name="{{ $name }}" value="" autocomplete="new-password" placeholder="{{ $value ? 'Saved. Leave empty to keep it.' : 'Not set' }}">
                    @if ($value)
                        <label class="form-check mt-2 mb-0"><input type="checkbox" class="form-check-input" name="remove_{{ $name }}" value="1"><span class="form-check-label small text-secondary">Remove the saved value</span></label>
                    @endif
                @else
                <input type="text" class="form-control" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" @readonly($locked)>
                @endif
        @endswitch
    @endif

    @if (! empty($field['help']))
        <div class="form-hint">{{ $field['help'] }}</div>
    @endif
</div>
