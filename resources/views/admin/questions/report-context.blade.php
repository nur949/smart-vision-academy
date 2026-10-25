@php
    $q = $item->question;
    $correct = $q?->correct_option !== null ? (int) $q->correct_option : null;
    $item->loadMissing(['user:id,name,email,phone', 'paper:id,title']);
@endphp
<div class="card mb-3">
    <div class="card-header">
        <h3 class="card-title">Report</h3>
        <div class="card-actions"><span class="badge {{ status_badge($item->status === 'open' ? 'new' : $item->status) }}">{{ \App\Models\QuestionReport::STATUSES[$item->status] ?? $item->status }}</span></div>
    </div>
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-3">Reason</dt>
            <dd class="col-sm-9">{{ \App\Models\QuestionReport::REASONS[$item->reason] ?? $item->reason }}</dd>
            <dt class="col-sm-3">Message</dt>
            <dd class="col-sm-9 text-break" style="white-space:pre-line">{{ $item->note ?: 'No message.' }}</dd>
            <dt class="col-sm-3">Reported by</dt>
            <dd class="col-sm-9 text-break">
                @if ($item->user)
                    {{ $item->user->name }} <span class="text-secondary">{{ $item->user->email ?: $item->user->phone }}</span>
                @else
                    <span class="text-secondary">Guest</span>
                @endif
            </dd>
            <dt class="col-sm-3">Reported</dt>
            <dd class="col-sm-9">{{ dhaka_time($item->created_at) }}</dd>
            @if ($item->paper)
                <dt class="col-sm-3">From paper</dt>
                <dd class="col-sm-9"><a href="{{ route('admin.papers.questions', $item->paper_id) }}">{{ $item->paper->title }}</a></dd>
            @endif
            @if ($item->resolved_at)
                <dt class="col-sm-3">Closed</dt>
                <dd class="col-sm-9">{{ dhaka_time($item->resolved_at) }}</dd>
            @endif
        </dl>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header">
        <h3 class="card-title">Question{{ $q ? ' #'.$q->id : '' }}</h3>
        @if ($q)
            <div class="card-actions"><a href="{{ route('admin.resource.edit', ['questions', $q->id]) }}" class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener">{!! icon('edit') !!} Edit question</a></div>
        @endif
    </div>
    <div class="card-body">
        @if (! $q)
            <p class="text-secondary mb-0">The question was deleted.</p>
        @else
            <div class="mb-3 text-break" style="white-space:pre-line">{{ $q->question }}</div>
            @if ($q->isMcq() && $q->options)
                <ol class="list-unstyled mb-3">
                    @foreach ($q->options as $i => $opt)
                        <li class="d-flex gap-2 py-1 {{ $i === $correct ? 'fw-bold text-success' : '' }}">
                            <span class="text-nowrap">{{ \App\Models\Question::LETTERS[$i] ?? $i + 1 }}.</span>
                            <span class="text-break">{{ $opt }}</span>
                            @if ($i === $correct)<span class="badge bg-green-lt ms-auto">Correct answer</span>@endif
                        </li>
                    @endforeach
                </ol>
            @elseif ($q->model_answer)
                <div class="form-label mb-1">Model answer</div>
                <div class="mb-3 text-break" style="white-space:pre-line">{{ $q->model_answer }}</div>
            @endif
            <div class="form-label mb-1">
                Explanation
                @unless ($q->explanation_reviewed)<span class="badge bg-yellow-lt ms-1">Needs review</span>@endunless
            </div>
            <div class="text-break {{ $q->explanation ? '' : 'text-secondary' }}" style="white-space:pre-line">{{ $q->explanation ?: 'No explanation yet.' }}</div>
        @endif
    </div>
</div>
