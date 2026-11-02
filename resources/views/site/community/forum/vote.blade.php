{{-- Upvote control. Expects $type ('question'|'answer'), $post and $myVotes. --}}
@php
    $me = auth()->user();
    $on = in_array($type.':'.$post->id, $myVotes, true);
@endphp
<div class="cm-vote">
    @if (! $me)
        <a href="{{ route('login') }}" class="cm-vote-btn" aria-label="{{ __('Log in to vote') }}" title="{{ __('Log in to vote') }}">{!! icon('arrow-up') !!}</a>
    @elseif ($me->id === $post->user_id)
        <span class="cm-vote-btn is-off" title="{{ __('You cannot vote on your own post.') }}">{!! icon('arrow-up') !!}</span>
    @else
        <form method="POST" action="{{ route('forum.vote', [$type, $post->id]) }}" data-cm-vote>
            @csrf
            <button class="cm-vote-btn {{ $on ? 'is-on' : '' }}" aria-pressed="{{ $on ? 'true' : 'false' }}" aria-label="{{ __('Upvote') }}" title="{{ __('Upvote. Click again to remove your vote.') }}">{!! icon('arrow-up') !!}</button>
        </form>
    @endif
    <b data-vote-count>{{ num($post->votes_count) }}</b>
    <small>{{ __('votes') }}</small>
</div>
