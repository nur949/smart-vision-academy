@include('site.jobs._assets')
<nav class="jb-sub" aria-label="{{ __('Employer portal') }}">
    <div class="container">
        <a href="{{ route('employer.dashboard') }}" class="{{ request()->routeIs('employer.dashboard') ? 'active' : '' }}">{!! icon('grid') !!} {{ __('Dashboard') }}</a>
        <a href="{{ route('employer.jobs') }}" class="{{ request()->routeIs('employer.jobs', 'employer.jobs.edit', 'employer.jobs.applicants') ? 'active' : '' }}">{!! icon('briefcase') !!} {{ __('My jobs') }}</a>
        <a href="{{ route('employer.jobs.create') }}" class="{{ request()->routeIs('employer.jobs.create') ? 'active' : '' }}">{!! icon('plus') !!} {{ __('Post a job') }}</a>
        <a href="{{ route('employer.profile') }}" class="{{ request()->routeIs('employer.profile') ? 'active' : '' }}">{!! icon('building') !!} {{ __('Company profile') }}</a>
        @if (\App\Models\Employer::paidPosting())<a href="{{ route('employer.packages') }}" class="{{ request()->routeIs('employer.packages') ? 'active' : '' }}">{!! icon('wallet') !!} {{ __('Job post packages') }}</a>@endif
    </div>
</nav>
@php $emp = auth()->user()?->employerProfile; @endphp
@if ($emp && ! $emp->isApproved())
    <div class="container">
        <div class="ep-banner ep-banner-{{ $emp->status }}" role="status">
            {!! icon($emp->status === 'rejected' ? 'alert' : 'clock') !!}
            <div>
                <strong>{{ __(\App\Models\Employer::STATUSES[$emp->status] ?? $emp->status) }}</strong>
                <p>{{ $emp->status === 'rejected' ? ($emp->review_note ?: __('Please update your company details and contact the Academy.')) : __('We check every organisation before its jobs go live. You can prepare jobs as drafts meanwhile. Adding your registration number and document speeds this up.') }}</p>
            </div>
        </div>
    </div>
@endif
