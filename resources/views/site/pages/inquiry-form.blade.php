{{-- Shared inquiry form. Pass $department (fixed) or let the visitor choose. --}}
<form method="POST" action="{{ route('inquiry') }}" class="form-card" x-data="ajaxForm" @submit.prevent="submit">
    @csrf
    <div class="alert alert-success" x-show="done" x-text="message" x-cloak></div>
    <div class="alert alert-error" x-show="hasError" x-text="errorText" x-cloak></div>
    @include('site.partials.errors')
    <input type="text" name="website" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
    @if (! empty($heading))<h2 style="font-size:1.3rem">{{ $heading }}</h2>@endif
    @if (! empty($department))
        <input type="hidden" name="department" value="{{ $department }}">
    @else
        <div class="field">
            <label for="department">I want to talk about</label>
            <select class="select" id="department" name="department">@foreach (\App\Models\Taxonomy::DEPARTMENTS as $k => $l)<option value="{{ $k }}" @selected(old('department', request('dept')) === $k)>{{ $l }}</option>@endforeach</select>
        </div>
    @endif
    <div class="form-row">
        <div class="field"><label for="iq_name">Name <span class="req">*</span></label><input class="input" id="iq_name" name="name" value="{{ old('name', auth()->user()?->name) }}" required></div>
        <div class="field"><label for="iq_phone">Mobile <span class="req">*</span></label><input class="input" id="iq_phone" name="phone" value="{{ old('phone', auth()->user()?->phone) }}" required inputmode="tel"></div>
    </div>
    <div class="field"><label for="iq_email">Email</label><input type="email" class="input" id="iq_email" name="email" value="{{ old('email', auth()->user()?->email) }}"></div>
    <div class="field"><label for="iq_subject">Subject</label><input class="input" id="iq_subject" name="subject" value="{{ old('subject', $subject ?? '') }}"></div>
    <div class="field"><label for="iq_message">Message <span class="req">*</span></label><textarea class="textarea" id="iq_message" name="message" required>{{ old('message') }}</textarea></div>
    <button class="btn btn-primary btn-lg" :disabled="busy">{!! icon('send') !!} Send message</button>
</form>
