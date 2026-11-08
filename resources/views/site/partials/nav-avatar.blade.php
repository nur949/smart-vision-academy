{{-- The account button shows the learner's photo, or the default figure when there is none or nobody is signed in. --}}
<span class="nav-av">
    @if (! empty($user?->avatar))
        <img src="{{ media($user->avatar) }}" alt="" width="40" height="40">
    @else
        <img src="{{ asset('assets/site/avatar-default.svg') }}" alt="" width="40" height="40" class="nav-av-default">
    @endif
</span>
