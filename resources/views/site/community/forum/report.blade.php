{{-- Report abuse. Expects $question, $answerId (nullable) and $reasons. --}}
@auth
<details class="cm-report">
    <summary>{!! icon('flag') !!} <span>{{ __('Report') }}</span></summary>
    <form method="POST" action="{{ route('forum.report', $question->slug) }}" class="cm-report-form">
        @csrf
        @if ($answerId)<input type="hidden" name="answer_id" value="{{ $answerId }}">@endif
        <label for="rr-{{ $answerId ?? 'q' }}">{{ __('What is wrong?') }}</label>
        <select class="select" id="rr-{{ $answerId ?? 'q' }}" name="reason" required>
            @foreach ($reasons as $k => $l)<option value="{{ $k }}">{{ __($l) }}</option>@endforeach
        </select>
        <label for="rn-{{ $answerId ?? 'q' }}" class="sr-only">{{ __('Note (optional)') }}</label>
        <input class="input" id="rn-{{ $answerId ?? 'q' }}" name="note" maxlength="500" placeholder="{{ __('Note (optional)') }}">
        <button class="btn btn-sm btn-outline">{{ __('Send report') }}</button>
    </form>
</details>
@endauth
