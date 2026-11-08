{{-- Student account menu links, shared by the site header and the student panel. Needs $me, $item (link class) and $unread. --}}
@php
    $meDone = $me->profileCompletion();
    $meCart = array_sum(array_map('intval', (array) session('cart', [])));
    // Feature pages appear once their module is installed and switched on.
    $meEqb = Route::has('student.eqb.index') && (string) setting('eqb_enabled', '1') === '1';
    $meRecharge = Route::has('student.wallet.recharge') && (string) setting('wallet_recharge_enabled', '1') === '1';
    $meChallenge = Route::has('challenge.index') && (string) setting('challenge_enabled', '1') === '1';
    $meWithdraw = Route::has('student.wallet.withdraw') && (string) setting('wallet_withdraw_enabled', '1') === '1';
@endphp
<a href="{{ route('student.dashboard') }}" class="{{ $item }}">{!! icon('home') !!} {{ __('My dashboard') }}</a>
<a href="{{ route('student.profile') }}" class="{{ $item }}">{!! icon('user') !!} {{ __('Profile') }} @if ($meDone < 100)<em class="nb-tag nb-tag-red">{{ __(':n% completed', ['n' => num($meDone)]) }}</em>@endif</a>
<span class="nb-sep" aria-hidden="true"></span>
@if ($meEqb)<a href="{{ route('student.eqb.index') }}" class="{{ $item }}">{!! icon('clipboard') !!} {{ __('E-Question Builder') }}</a>@endif
<a href="{{ route('student.courses') }}" class="{{ $item }}">{!! icon('graduation') !!} {{ __('My courses') }}</a>
<a href="{{ route('student.exams') }}" class="{{ $item }}">{!! icon('trophy') !!} {{ __('Exams and results') }}</a>
@if ($meChallenge)<a href="{{ route('challenge.index') }}" class="{{ $item }}">{!! icon('trophy') !!} {{ __('Challenge') }}</a>@endif
@if (Route::has('student.league'))<a href="{{ route('student.league') }}" class="{{ $item }}">{!! icon('shield') !!} {{ __('My league') }}</a>@endif
@if (Route::has('student.favourites'))<a href="{{ route('student.favourites') }}" class="{{ $item }}">{!! icon('heart') !!} {{ __('My favourites') }}</a>@endif
@if (Route::has('qb.bookmarks'))<a href="{{ route('qb.bookmarks') }}" class="{{ $item }}">{!! icon('star') !!} {{ __('Bookmarks') }}</a>@endif
@if (Route::has('qb.mistakes'))<a href="{{ route('qb.mistakes') }}" class="{{ $item }}">{!! icon('refresh') !!} {{ __('Mistake Vault') }}</a>@endif
<span class="nb-sep" aria-hidden="true"></span>
<a href="{{ route('cart') }}" class="{{ $item }}">{!! icon('cart') !!} {{ __('Cart') }} <em class="nb-tag nb-tag-count">{{ num($meCart) }}</em></a>
<a href="{{ route('student.orders') }}" class="{{ $item }}">{!! icon('package') !!} {{ __('My orders') }}</a>
@if (Route::has('jobs.tracker'))<a href="{{ route('jobs.tracker') }}" class="{{ $item }}">{!! icon('briefcase') !!} {{ __('My Applications') }}</a>@endif
<span class="nb-sep" aria-hidden="true"></span>
@if (Route::has('student.grow.index'))<a href="{{ route('student.grow.index') }}" class="{{ $item }}">{!! icon('gift') !!} {{ __('Referrals and rewards') }}</a>@endif
@if ($meRecharge)<a href="{{ route('student.wallet.recharge') }}" class="{{ $item }}">{!! icon('wallet') !!} {{ __('Recharge') }}</a>@endif
@if ($meWithdraw)<a href="{{ route('student.wallet.withdraw') }}" class="{{ $item }}">{!! icon('download') !!} {{ __('Withdraw') }}</a>@endif
<span class="nb-sep" aria-hidden="true"></span>
@if (Route::has('business.apply'))<a href="{{ route('business.apply') }}" class="{{ $item }}">{!! icon('building') !!} {{ __('Open a business account') }}</a>@endif
@if (Route::has('student.settings'))<a href="{{ route('student.settings') }}" class="{{ $item }}">{!! icon('settings') !!} {{ __('Settings') }}</a>@endif
<a href="{{ route('student.notifications') }}" class="{{ $item }}">{!! icon('bell') !!} {{ __('Notifications') }} @if ($unread)<b>{{ num($unread) }}</b>@endif</a>
