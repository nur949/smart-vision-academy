@php
    // Sidebar for the learner area and the Question Bank: one map, so both show the same menu.
    // Each row: [route, active patterns, icon, label, signed-in only]. Links whose module is not installed drop out.
    $signedIn = auth()->check();
    $challengeOn = Route::has('challenge.index') && (string) setting('challenge_enabled', '1') === '1';
    $unreadCount = $signedIn ? ($unread ?? auth()->user()->unreadNotifications()->count()) : 0;
    $panelNav = [
        '' => [
            ['student.dashboard', ['student.dashboard'], 'home', __('Dashboard'), true],
            ['books.index', ['books.*'], 'book', __('Books'), false],
            ['student.profile', ['student.profile'], 'user', __('Profile'), true],
            ['exampro.subscribe', ['exampro.subscribe'], 'star', __('Pricing'), false],
        ],
        // One entry for questions and practice, as the client brief asks; GK lives inside it.
        __('Question Bank & Practice') => [
            ['qb.hub', ['qb.hub', 'qb.paper', 'qb.paper.*', 'qb.institution*', 'qb.post*', 'qb.subject*', 'qb.models'], 'zap', __('Question Bank'), false],
            ['qb.fast', ['qb.fast*', 'practice.*'], 'play-circle', __('Practice'), false],
            ['exams.index', ['exams.*'], 'timer', __('Exams'), false],
            ['challenge.index', ['challenge.*'], 'trophy', __('Challenge'), true],
            ['qb.gk', ['qb.gk', 'gk.*'], 'grid', __('GK & Affairs'), false],
            ['engage.leaderboard', ['engage.leaderboard*'], 'bar-chart', __('Leaderboard'), false],
            ['student.league', ['student.league'], 'shield', __('My league'), true],
        ],
        __('Learning progress') => [
            ['qb.mistakes', ['qb.mistakes'], 'refresh', __('Mistake Vault'), true],
            ['qb.bookmarks', ['qb.bookmarks'], 'star', __('Bookmarks'), true],
            ['student.favourites', ['student.favourites*'], 'heart', __('My favourites'), true],
            ['student.achievements', ['student.achievements*'], 'award', __('Achievements'), true],
            ['qb.progress', ['qb.progress'], 'chart', __('Subject Progress'), true],
            ['student.streak', ['student.streak*'], 'history', __('Activity Log'), true],
            ['student.exams', ['student.exams'], 'trophy', __('Exams and results'), true],
            ['student.osce.results', ['student.osce.*'], 'stethoscope', __('OSCE results'), true],
        ],
        __('Study & Resources') => [
            ['student.courses', ['student.courses*', 'student.lessons.*', 'student.enrollments.*'], 'graduation', __('My courses'), true],
            ['student.classes', ['student.classes'], 'live', __('Classes'), true],
            ['student.materials', ['student.materials'], 'file-text', __('Materials'), true],
            ['courses.index', ['courses.*'], 'search', __('Courses'), false],
            ['qb.papers', ['qb.papers'], 'clipboard', __('Question Papers'), false],
            ['student.eqb.index', ['student.eqb.*'], 'clipboard', __('E-Question Builder'), true],
            ['student.notes', ['student.notes*'], 'pen', __('Hand Notes'), true],
            ['student.flashcards', ['student.flashcards*'], 'layers', __('My flashcards'), true],
            ['student.planner', ['student.planner*'], 'calendar', __('Study planner'), true],
            ['student.exampro.packs', ['student.exampro.*'], 'layers', __('My test packs'), true],
            ['student.careplans.index', ['student.careplans.*'], 'clipboard', __('My care plans'), true],
            ['student.diary.index', ['student.diary.*'], 'book-open', __('Rotation diary'), true],
            ['student.trainings', ['student.trainings*'], 'award', __('My trainings'), true],
            ['resources.index', ['resources.*'], 'file-text', __('Free resources'), false],
            ['tools.index', ['tools.*'], 'ruler', __('Study Tools'), false],
        ],
        __('My account') => [
            ['student.orders', ['student.orders'], 'cart', __('Book orders'), true],
            ['student.wallet.recharge', ['student.wallet.*'], 'wallet', __('Wallet'), true],
            ['student.settings', ['student.settings*'], 'settings', __('Settings'), true],
            ['student.grow.index', ['student.grow.*'], 'gift', __('Rewards and installments'), true],
            ['student.notifications', ['student.notifications'], 'bell', __('Notifications'), true],
        ],
        __('Community') => [
            ['forum.index', ['forum.*'], 'message', __('Forum'), false],
            ['community.index', ['community.*'], 'users', __('Community'), false],
            ['student.buddy', ['student.buddy*'], 'users', __('Study buddy'), true],
            ['stories.share', ['stories.share*'], 'star', __('Share your result'), true],
        ],
    ];
@endphp
<nav class="stu-nav">
    @foreach ($panelNav as $section => $links)
        @php $links = array_filter($links, fn ($l) => Route::has($l[0]) && ($signedIn || ! $l[4]) && ($l[0] !== 'challenge.index' || $challengeOn)); @endphp
        @if ($links)
            @if ($section !== '')<div class="stu-sec">{{ $section }}</div>@endif
            @foreach ($links as [$route, $match, $ic, $label])
                <a href="{{ route($route) }}" class="stu-link {{ request()->routeIs(...$match) ? 'active' : '' }}">{!! icon($ic) !!}<span>{{ $label }}</span>@if ($route === 'student.notifications' && $unreadCount)<b class="stu-badge">{{ $unreadCount }}</b>@endif @if ($route === 'qb.fast')<b class="stu-free">{{ __('Free') }}</b>@endif</a>
            @endforeach
        @endif
    @endforeach
    @unless ($signedIn)
        <div class="stu-guest-cta">
            <p>{{ __('Log in to save progress, bookmarks and wrong answers.') }}</p>
            <a href="{{ route('login') }}" class="btn btn-primary btn-block">{{ __('Log in') }}</a>
            <a href="{{ route('register') }}" class="btn btn-outline btn-block">{{ __('Sign up free') }}</a>
        </div>
    @endunless
</nav>
@include('site.partials.nav-scroll', ['panel' => 'learner'])
