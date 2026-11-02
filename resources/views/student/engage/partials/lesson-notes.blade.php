@php
    $lnEmbed = (string) $lesson->embedUrl();
    $lnSeek = str_contains($lnEmbed, 'youtube') || str_contains($lnEmbed, 'vimeo');
    $lnNotes = \App\Models\LessonNote::where('user_id', auth()->id())->where('lesson_id', $lesson->id)
        ->orderByRaw('at_seconds IS NULL, at_seconds')->orderBy('id')->limit(300)->get()
        ->map(fn ($n) => $n->toClient())->values();
@endphp
@push('head')
<link rel="stylesheet" href="{{ asset('assets/site/mod-engage.css') }}?v={{ filemtime(public_path('assets/site/mod-engage.css')) }}">
{{-- The student layout has no "alpine" stack; a deferred script in head still runs before Alpine. --}}
<script src="{{ asset('assets/site/mod-engage.js') }}?v={{ filemtime(public_path('assets/site/mod-engage.js')) }}" defer></script>
@endpush
<section class="lc-block" id="my-notes" x-data="lessonNotes"
    data-url="{{ route('student.notes.store', $lesson) }}" data-notes="{{ $lnNotes->toJson() }}" data-seek="{{ $lnSeek ? '1' : '0' }}"
    data-failed="{{ __('Could not save. Please try again.') }}" data-bad-time="{{ __('Write the time as minutes:seconds, for example 12:34.') }}"
    data-need-body="{{ __('Write your note first.') }}" data-label-note="{{ __('Note') }}" data-label-bookmark="{{ __('Bookmark') }}" data-label-jump="{{ __('Play from this time') }}" data-confirm="{{ __('Delete this note?') }}">
    <div class="lc-block-head"><h2>{{ __('My notes and bookmarks') }}</h2><a href="{{ route('student.notes') }}" class="ld-link">{{ __('All my notes') }} {!! icon('arrow-right') !!}</a></div>
    <form class="eg-notes-form" @submit.prevent="save">
        <div class="eg-notes-row">
            <div class="eg-seg" role="group" aria-label="{{ __('Type') }}">
                <button type="button" :class="noteClass" @click="setNote">{{ __('Note') }}</button>
                <button type="button" :class="bookmarkClass" @click="setBookmark">{{ __('Bookmark') }}</button>
            </div>
            <label class="eg-sr" for="ln-time">{{ __('Video time') }}</label>
            <input id="ln-time" type="text" inputmode="numeric" class="input" x-model="time" placeholder="{{ __('12:34') }}" maxlength="8" autocomplete="off">
            @if ($lnSeek)<button type="button" class="tbtn tbtn-sm tbtn-ghostdark" @click="useNow" x-show="hasTime">{!! icon('clock') !!} {{ __('Use') }} <span x-text="nowLabel"></span></button>@endif
        </div>
        <label class="eg-sr" for="ln-body">{{ __('Note') }}</label>
        <textarea id="ln-body" class="textarea" x-model="body" maxlength="1000" rows="2" placeholder="{{ __('For example: drug of choice for eclampsia is magnesium sulphate') }}"></textarea>
        <div class="eg-notes-row">
            <button class="tbtn tbtn-sm tbtn-red" :disabled="busy">{!! icon('plus') !!} {{ __('Save') }}</button>
            <span class="eg-err" x-show="hasError" x-text="error" role="alert" style="margin:0"></span>
        </div>
    </form>
    <ul class="eg-notes-list">
        <template x-for="n in notes" :key="n.id">
            <li>
                <button type="button" class="eg-time" :data-at="n.at" @click="jump" :disabled="n.noSeek" :aria-label="n.label"><span x-text="n.timeText"></span></button>
                <div><p x-text="n.body"></p><small x-text="n.typeLabel"></small></div>
                <button type="button" class="eg-del" :data-id="n.id" @click="remove" aria-label="{{ __('Delete') }}">{!! icon('trash') !!}</button>
            </li>
        </template>
    </ul>
    <p class="lc-empty" x-show="isEmpty" style="margin-top:10px">{{ __('No notes yet. Pause the video at an important point, then save a note or bookmark with the time.') }}</p>
</section>
