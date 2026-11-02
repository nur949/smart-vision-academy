{{-- Class chat: live during the class (polled), replay under the recording afterwards. Expects $lesson. --}}
@php
    $chatOpen = \App\Http\Controllers\Community\LessonChatController::isOpen($lesson);
    $chatMessages = \App\Models\LessonChatMessage::where('lesson_id', $lesson->id)->where('is_hidden', false)
        ->orderByRaw('offset_seconds is null, offset_seconds')->orderBy('id')->limit(1500)->get();
@endphp
@if ($chatOpen || $chatMessages->isNotEmpty())
@once
    @push('head')
        <link rel="stylesheet" href="{{ asset('assets/site/mod-community.css') }}?v={{ filemtime(public_path('assets/site/mod-community.css')) }}">
        <script src="{{ asset('assets/site/mod-community.js') }}?v={{ filemtime(public_path('assets/site/mod-community.js')) }}" defer></script>
    @endpush
@endonce
<section class="lc-block cm-chat" id="class-chat"
    @if ($chatOpen) data-cm-chat data-feed="{{ route('student.lessons.chat', $lesson) }}" data-post="{{ route('student.lessons.chat.post', $lesson) }}" data-after="{{ $chatMessages->max('id') ?? 0 }}"
    data-closed-text="{{ __('The class chat is closed. Messages stay here as a replay.') }}" data-slow-text="{{ __('You are sending too fast. Wait a few seconds.') }}" data-fail-text="{{ __('Could not send. Check your connection and try again.') }}" @endif>
    <div class="lc-block-head">
        <h2>{!! icon($chatOpen ? 'live' : 'message') !!} {{ $chatOpen ? __('Class chat') : __('Class chat replay') }}</h2>
        <small class="muted">{{ trans_choice(':n message|:n messages', $chatMessages->count(), ['n' => num($chatMessages->count())]) }}</small>
    </div>
    <ol class="cm-chat-log" data-chat-log aria-live="polite">
        @foreach ($chatMessages as $m)
            <li><span class="cm-chat-time">{{ $m->stamp() }}</span><strong>{{ $m->name }}</strong><span class="cm-chat-body">{{ $m->body }}</span></li>
        @endforeach
        @if ($chatOpen && $chatMessages->isEmpty())<li class="cm-chat-empty" data-chat-empty>{{ __('No messages yet. Say salam to your class.') }}</li>@endif
    </ol>
    @if ($chatOpen)
        <form class="cm-chat-form" data-chat-form>
            <label class="sr-only" for="cm-chat-in">{{ __('Message') }}</label>
            <input class="input" id="cm-chat-in" name="body" maxlength="500" autocomplete="off" required placeholder="{{ __('Write a question or reply') }}">
            <button class="tbtn tbtn-red" aria-label="{{ __('Send') }}">{!! icon('send') !!}</button>
        </form>
        <p class="cm-chat-note muted small" data-chat-note>{{ __('Messages are saved and shown under the recording. Be respectful.') }}</p>
    @endif
</section>
@endif
