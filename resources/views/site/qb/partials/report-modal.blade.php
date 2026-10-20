<div class="qb-modal" data-report-modal hidden role="dialog" aria-modal="true" aria-label="{{ __('Report an error') }}">
    <div class="qb-modal-box">
        <div class="qb-modal-head"><strong>{{ __('Report a problem') }}</strong><button type="button" data-report-close aria-label="{{ __('Close') }}">{!! icon('x') !!}</button></div>
        <form method="POST" data-report-form>
            @csrf
            @if (isset($paper))<input type="hidden" name="paper_id" value="{{ $paper->id }}">@endif
            <div class="field">
                <label>{{ __('What is wrong?') }}</label>
                <select name="reason" class="select" required>@foreach (\App\Models\QuestionReport::REASONS as $k => $l)<option value="{{ $k }}">{{ __($l) }}</option>@endforeach</select>
            </div>
            <div class="field"><label>{{ __('Details (optional)') }}</label><textarea name="note" class="textarea" rows="3" maxlength="1000"></textarea></div>
            <button class="tbtn tbtn-red btn-block">{{ __('Send report') }}</button>
        </form>
        <p class="qb-modal-ok" hidden>{!! icon('check-circle') !!} {{ __('Thank you. Our team will review it.') }}</p>
    </div>
</div>
