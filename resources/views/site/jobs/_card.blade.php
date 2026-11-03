@php $open = $job->isOpen(); $left = $job->daysLeft(); @endphp
<article class="jb-card {{ $open ? '' : 'is-closed' }}">
    <div class="jb-card-main">
        <div class="jb-card-tags">
            <span class="jb-cat jb-cat-{{ $job->category }}">{{ $job->categoryLabel() }}</span>
            <span class="jb-state {{ $open ? 'is-open' : 'is-closed' }}">{{ $open ? __('Open') : __('Closed') }}</span>
            @if ($job->is_own)<span class="jb-own">{{ __('Smart Vision vacancy') }}</span>@endif
        </div>
        <h3><a href="{{ $job->url() }}">{{ $job->label() }}</a></h3>
        <p class="jb-org">{!! icon('building') !!} {{ $job->organisation }}</p>
        <ul class="jb-meta">
            @if ($job->location || $job->country)<li>{!! icon('map-pin') !!} {{ collect([$job->location, $job->country !== 'Bangladesh' ? $job->country : null])->filter()->implode(', ') ?: $job->country }}</li>@endif
            <li>{!! icon('graduation') !!} {{ \Illuminate\Support\Str::limit($job->qualification, 90) }}</li>
            @if ($job->salaryVisible())<li>{!! icon('wallet') !!} {{ $job->salary_text }}</li>@endif
        </ul>
    </div>
    <div class="jb-card-side">
        <p class="jb-deadline">
            @if ($job->deadline_date)
                <small>{{ __('Deadline') }}</small>
                <b>{{ $job->deadlineText() }}</b>
                @if ($open && $left !== null && $left <= 7)<em>{{ $left === 0 ? __('Closes today') : __(':n days left', ['n' => num($left)]) }}</em>@endif
            @else
                <small>{{ __('Deadline') }}</small><b>{{ __('Not stated') }}</b>
            @endif
        </p>
        <div class="jb-card-actions">
            <a href="{{ $job->url() }}" class="btn btn-primary btn-sm">{{ __('View details') }}</a>
            @auth
                <form method="POST" action="{{ route('jobs.save', $job->slug) }}" x-data="jobSave" data-saved="{{ in_array($job->id, $savedIds ?? [], true) ? '1' : '0' }}" @submit.prevent="toggle">
                    @csrf
                    <button type="submit" class="btn btn-outline btn-sm jb-save" :class="savedClass" :aria-pressed="pressed" aria-label="{{ __('Save job') }}">{!! icon('heart') !!} <span x-text="label">{{ in_array($job->id, $savedIds ?? [], true) ? __('Saved') : __('Save') }}</span></button>
                </form>
            @else
                <a href="{{ route('login') }}" class="btn btn-outline btn-sm jb-save">{!! icon('heart') !!} {{ __('Save') }}</a>
            @endauth
        </div>
    </div>
</article>
