@php
    $qbUser = auth()->user();
    $qbPro = \App\Services\QbAccess::isPro($qbUser);
@endphp
@unless ($qbPro)
    <div class="qx-pro">
        <span class="qx-pro-ic">{!! icon('lock') !!}</span>
        <p>
            @if ($qbUser)
                {{ __('Free plan: :n answers and practice questions left today, plus the first :f answers of every paper.', ['n' => num(\App\Services\QbAccess::remaining($qbUser)), 'f' => num(\App\Services\QbAccess::freeQuestions())]) }}
            @else
                {{ __('You can see the first :f answers of every paper. Log in for :d more free answers a day.', ['f' => num(\App\Services\QbAccess::freeQuestions()), 'd' => num(\App\Services\QbAccess::dailyAllowance())]) }}
            @endif
        </p>
        @guest<a href="{{ route('login') }}" class="btn btn-outline">{{ __('Log in') }}</a>@endguest
        <a href="{{ route('exampro.subscribe') }}" class="btn btn-primary">{!! icon('star') !!} {{ __('Get Pro') }}</a>
    </div>
@endunless
