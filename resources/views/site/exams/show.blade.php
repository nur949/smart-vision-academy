@extends('layouts.site')
@section('title', $exam->meta_title ?: $exam->title)
@section('description', $exam->meta_description ?: ($exam->description ?: 'Online model test with timer, negative marking and merit list.'))

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Tests' => route('exams.index'), $exam->title => null], 'kicker' => $exam->isPublic() ? 'Free model test' : 'Exam', 'title' => $exam->title, 'text' => $exam->description])

<section class="page-body">
    <div class="container cart-layout">
        <div>
            <div class="fact-grid content-block" style="grid-template-columns:repeat(auto-fill,minmax(150px,1fr))">
                <div class="fact"><small>Questions</small><strong>{{ $exam->questions_count }}</strong></div>
                <div class="fact"><small>Total marks</small><strong>{{ $total }}</strong></div>
                <div class="fact"><small>Time</small><strong>{{ $exam->duration_minutes }} minutes</strong></div>
                <div class="fact"><small>Negative mark</small><strong>{{ (float) $exam->negative_mark > 0 ? (float) $exam->negative_mark.' per wrong' : 'None' }}</strong></div>
                @if ($exam->pass_mark !== null)<div class="fact"><small>Pass mark</small><strong>{{ (float) $exam->pass_mark }}</strong></div>@endif
                <div class="fact"><small>Attempts</small><strong>{{ $exam->max_attempts }}</strong></div>
                @if ($exam->starts_at)<div class="fact"><small>Opens</small><strong>{{ dhaka_time($exam->starts_at) }}</strong></div>@endif
                @if ($exam->ends_at)<div class="fact"><small>Closes</small><strong>{{ dhaka_time($exam->ends_at) }}</strong></div>@endif
            </div>

            <div class="content-block">
                <h2>Before you start</h2>
                <ul class="include-list">
                    @if ($exam->instructions)
                        @foreach (preg_split('/\r\n|\n/', $exam->instructions) as $line)@if (trim($line))<li>{!! icon('check-circle') !!} {{ $line }}</li>@endif @endforeach
                    @endif
                    <li>{!! icon('timer') !!} The timer starts when you press Start and does not pause. Answers are saved as you go.</li>
                    <li>{!! icon('send') !!} The test submits automatically when time is up.</li>
                    <li>{!! icon('trophy') !!} {{ $exam->result_mode === 'instant' ? 'You see your result right after submitting.' : 'Results and the merit list are published by the exam team.' }}</li>
                    <li>{!! icon('list') !!} Ranking: final marks, then fewer wrong answers, then shorter time.</li>
                </ul>
            </div>

            @if ($attempts->where('status', '!=', 'in_progress')->isNotEmpty())
                <div class="content-block">
                    <h2>Your attempts</h2>
                    <div class="table-wrap"><table class="table">
                        <thead><tr><th>Attempt ID</th><th>Date</th><th>Marks</th><th>Merit</th><th></th></tr></thead>
                        <tbody>
                        @foreach ($attempts->where('status', '!=', 'in_progress') as $a)
                            <tr>
                                <td><code>{{ $a->attempt_code }}</code></td>
                                <td class="small">{{ dhaka_time($a->submitted_at) }}</td>
                                <td>{{ $a->resultVisible() ? (float) $a->final_marks.' / '.(float) $a->total_marks : 'Pending' }}</td>
                                <td>{{ $a->resultVisible() ? ($a->merit_position ?? '-') : '-' }}</td>
                                <td><a href="{{ route('exams.result', $a->attempt_code) }}" class="link-arrow">View {!! icon('arrow-right') !!}</a></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table></div>
                </div>
            @endif
        </div>

        <aside class="summary-card">
            @if ($open)
                <h3>You have a test in progress</h3>
                <p class="muted small">Time keeps running. Continue now.</p>
                <a href="{{ route('exams.take', $open->token) }}" class="btn btn-accent btn-block btn-lg">Continue test {!! icon('arrow-right') !!}</a>
            @elseif ($error === 'login')
                <h3>Log in to take this test</h3>
                <p class="muted small">It is free. Your results and merit history stay in your account.</p>
                <a href="{{ route('login') }}" class="btn btn-primary btn-block">Log in</a>
                <a href="{{ route('register') }}" class="btn btn-outline btn-block mt-1">Create account</a>
            @elseif ($error)
                <h3>Not available</h3>
                <div class="alert alert-warn">{{ $error }}</div>
                @if ($exam->course && $exam->access === 'course')<a href="{{ $exam->course->url() }}" class="btn btn-primary btn-block">View the course</a>@endif
                @if ($exam->resultsReleased())<a href="{{ route('exams.merit', $exam->slug) }}" class="btn btn-outline btn-block mt-1">Merit list</a>@endif
            @elseif ($left <= 0)
                <h3>No attempts left</h3>
                <p class="muted small">You have used all attempts for this test.</p>
                @if ($exam->resultsReleased())<a href="{{ route('exams.merit', $exam->slug) }}" class="btn btn-outline btn-block">Merit list</a>@endif
            @else
                <h3>Ready?</h3>
                <form method="POST" action="{{ route('exams.start', $exam->slug) }}">
                    @csrf
                    @include('site.partials.errors')
                    @guest
                        @if ($exam->collect_guest_info)
                            <div class="field"><label for="guest_name">Your name <span class="req">*</span></label><input class="input" id="guest_name" name="guest_name" value="{{ old('guest_name') }}" required></div>
                            <div class="field"><label for="guest_phone">Mobile number @if ((string) setting('exam_guest_phone_required', '1') === '1')<span class="req">*</span>@endif</label><input class="input" id="guest_phone" name="guest_phone" value="{{ old('guest_phone') }}" inputmode="tel" @required((string) setting('exam_guest_phone_required', '1') === '1') placeholder="01XXXXXXXXX"><div class="hint">Used to find your result and merit later.</div></div>
                            <div class="field"><label for="guest_email">Email (optional)</label><input type="email" class="input" id="guest_email" name="guest_email" value="{{ old('guest_email') }}"></div>
                        @endif
                        <p class="small muted">Or <a href="{{ route('login') }}">log in</a> to save it to your dashboard.</p>
                    @endguest
                    <button class="btn btn-accent btn-block btn-lg">{!! icon('play') !!} Start test</button>
                    <p class="small muted center mt-1 mb-0">{{ $left }} {{ \Illuminate\Support\Str::plural('attempt', $left) }} left</p>
                </form>
            @endif
            @if ($exam->resultsReleased() && ! $error)
                <a href="{{ route('exams.merit', $exam->slug) }}" class="link-arrow mt-2" style="display:inline-flex">See merit list {!! icon('arrow-right') !!}</a>
            @endif
        </aside>
    </div>
</section>
@endsection
