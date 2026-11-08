@if (auth()->user()?->isSuperAdmin() && ! $target->isSuperAdmin() && $target->id !== auth()->id())
    <form method="POST" action="{{ route('admin.impersonate', $target) }}" class="d-inline" data-confirm="Sign in as {{ $target->name }}? You can come back with the bar at the top of the page.">
        @csrf
        <button type="submit" class="btn {{ $size ?? '' }} btn-outline-secondary" @disabled($target->status !== 'active') title="{{ $target->status !== 'active' ? 'Suspended accounts cannot be opened' : 'See the site exactly as this person does' }}">{!! icon('log-in') !!} Login as</button>
    </form>
@endif
