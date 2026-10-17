@php
    $opts = old('options', $item->options ?: ['', '', '', '']);
    $opts = array_pad(array_values($opts), 4, '');
    $correct = old('correct_option', $item->correct_option);
@endphp
<div class="mb-3" data-show-when="type=mcq">
    <div class="form-label">Options and correct answer <span class="text-danger">*</span></div>
    @foreach ($opts as $i => $opt)
        <div class="option-row">
            <input type="radio" class="form-check-input m-0" name="correct_option" value="{{ $i }}" id="correct_{{ $i }}" @checked((string) $correct === (string) $i) title="Mark as correct">
            <label class="letter" for="correct_{{ $i }}">{{ \App\Models\Question::LETTERS[$i] }}</label>
            <input type="text" class="form-control" name="options[{{ $i }}]" value="{{ $opt }}" placeholder="Option {{ \App\Models\Question::LETTERS[$i] }}">
        </div>
    @endforeach
    @if (count($opts) < 6)
        <div class="option-row">
            <span></span><span class="letter">{{ \App\Models\Question::LETTERS[count($opts)] }}</span>
            <input type="text" class="form-control" name="options[{{ count($opts) }}]" placeholder="Optional extra option">
        </div>
    @endif
    <div class="form-hint">Select the radio button next to the correct option. Bangla, English and mixed text are supported.</div>
</div>
