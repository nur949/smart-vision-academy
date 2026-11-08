{{-- Credit balance and plan under the name in the account menu (site header and student panel). --}}
@unless ($me->isStaff() || $me->isEmployer())
    @php
        $meBalance = class_exists(\App\Models\UserCredit::class) ? \App\Models\UserCredit::balance($me->id) : null;
        $mePro = \App\Services\QbAccess::isPro($me);
    @endphp
    <span class="nb-badges">
        @if ($meBalance !== null)<a href="{{ Route::has('student.grow.index') ? route('student.grow.index') : '#' }}" class="nb-chip nb-chip-green" title="{{ __('Credit balance') }}">৳{{ num((int) $meBalance) }}</a>@endif
        <a href="{{ Route::has('exampro.subscribe') ? route('exampro.subscribe') : '#' }}" class="nb-chip {{ $mePro ? 'nb-chip-brand' : 'nb-chip-red' }}">{{ $mePro ? __('Pro plan') : __('No plan') }}</a>
    </span>
@endunless
