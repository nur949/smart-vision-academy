@if ($jobs->isEmpty())
    <div class="empty">{!! icon('briefcase') !!}<h3>{{ __('No jobs yet') }}</h3><p>{{ __('Post your first vacancy. It goes live after a quick check.') }} <a href="{{ route('employer.jobs.create') }}">{{ __('Post a job') }}</a></p></div>
@else
    <div class="ep-table-wrap">
        <table class="ep-table">
            <thead><tr><th>{{ __('Job') }}</th><th>{{ __('Status') }}</th><th>{{ __('Deadline') }}</th><th class="num">{{ __('Applicants') }}</th><th><span class="sr-only">{{ __('Actions') }}</span></th></tr></thead>
            <tbody>
            @foreach ($jobs as $job)
                <tr>
                    <td data-label="{{ __('Job') }}"><strong>{{ $job->label() }}</strong>@if ($job->status === 'rejected' && $job->review_note)<small class="ep-reason">{{ $job->review_note }}</small>@endif</td>
                    <td data-label="{{ __('Status') }}"><span class="jb-status jb-status-{{ $job->status === 'published' ? ($job->isOpen() ? 'selected' : 'withdrawn') : ($job->status === 'pending' ? 'interview' : 'withdrawn') }}">{{ $job->status === 'published' && ! $job->isOpen() ? __('Closed') : __(\App\Models\JobPost::STATUSES[$job->status] ?? $job->status) }}</span></td>
                    <td data-label="{{ __('Deadline') }}">{{ $job->deadlineText() ?: '-' }}</td>
                    <td data-label="{{ __('Applicants') }}" class="num">@if ($job->is_own)<a href="{{ route('employer.jobs.applicants', $job) }}">{{ num($job->applicants_count ?? 0) }}</a>@else<span class="jb-muted" title="{{ __('Applications go to your own website or address') }}">-</span>@endif</td>
                    <td class="ep-actions">
                        <a href="{{ route('employer.jobs.edit', $job) }}" class="btn btn-outline btn-sm">{{ __('Edit') }}</a>
                        @if ($job->status === 'published')<a href="{{ $job->url() }}" class="btn btn-outline btn-sm">{{ __('View') }}</a>@endif
                        <a href="{{ route('employer.jobs.create', ['copy' => $job->id]) }}" class="btn btn-outline btn-sm">{{ __('Copy') }}</a>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif
