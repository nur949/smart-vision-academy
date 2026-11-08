@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('About us'))
@section('description', __(setting('about_intro', 'Smart Vision Academy connects nursing coaching, online examinations and publications in one platform.')))

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['About' => null], 'kicker' => 'About Smart Vision Academy', 'title' => setting('about_title', 'An academy built *by nurses, for nurses*'), 'text' => setting('about_intro', 'Institution, coaching and publications working together so every nursing and midwifery student can prepare with confidence.')])
@include('site.partials.brand-banner', ['key' => 'about_banner', 'alt' => 'Smart Vision Academy: publications, coaching, higher education guidance, research and training'])

<section class="section">
    <div class="container split">
        <div data-reveal>
            <div class="media-frame">
                @if (setting('about_image'))<img src="{{ media(setting('about_image')) }}" alt="Smart Vision Academy">@else{!! icon('graduation', 'icon art-icon') !!}@endif
            </div>
        </div>
        <div>
            <span class="kicker">{{ __('Who we are') }}</span>
            <div class="prose">{!! __(setting('about_body', '<p>Smart Vision Academy prepares nursing and midwifery students for admission tests, BNMC licensing, government and private recruitment, and year-wise academic exams.</p><p>Our coaching, online examinations and Smart Vision Publications share one platform, so a student can join a batch, practise with model tests, order the right books and get supplementary material from a QR code in the book.</p>')) !!}</div>
            <div class="mv-grid mt-3">
                <div class="mv"><h3>{!! icon('target') !!} {{ __('Mission') }}</h3><p class="mb-0">{{ __(setting('about_mission', 'Make quality exam preparation affordable and reachable for every nursing student in Bangladesh.')) }}</p></div>
                <div class="mv"><h3>{!! icon('eye') !!} {{ __('Vision') }}</h3><p class="mb-0">{{ __(setting('about_vision', 'A trusted national platform for nursing education, careers and research.')) }}</p></div>
            </div>
        </div>
    </div>
</section>

@if ($stats->isNotEmpty())
    <section class="section-sm"><div class="container"><div class="stats-band">
        @foreach ($stats->take(4) as $s)<div class="stat"><span class="s-icon">{!! icon($s->icon ?: 'chart') !!}</span><div><strong>{{ num($s->value) }}</strong><span>{{ __($s->label) }}</span></div></div>@endforeach
    </div></div></section>
@endif

@if (setting('chairman_message'))
    <section class="section">
        <div class="container">
            <div class="chairman" data-reveal>
                <div class="pic">@if (setting('chairman_photo'))<img src="{{ media(setting('chairman_photo')) }}" alt="{{ setting('chairman_name') }}">@else{!! icon('user') !!}@endif</div>
                <div>
                    <span class="kicker">{{ __('Message from the Chairman') }}</span>
                    <blockquote style="margin:0 0 1rem;font-size:1.12rem;color:var(--ink);line-height:1.7">{!! nl2br(e(setting('chairman_message'))) !!}</blockquote>
                    @php($chair = trim((string) setting('chairman_name')))<strong style="color:var(--ink)">{{ $chair !== '' && ! str_starts_with(strtolower($chair), 'chairman') ? $chair : __(setting('site_name', 'Smart Vision Academy')) }}</strong><div class="small muted">{{ __('Chairman, :site', ['site' => __(setting('site_name', 'Smart Vision Academy'))]) }}</div>
                </div>
            </div>
        </div>
    </section>
@endif

@foreach (\App\Models\TeamMember::GROUPS as $key => $label)
    @if ($team->has($key))
        <section class="section {{ $loop->odd ? 'section-soft' : '' }}">
            <div class="container">
                <div class="section-head"><h2>{{ $label === 'Faculty / instructor' ? __('Our faculty') : __(\Illuminate\Support\Str::plural($label)) }}</h2></div>
                <div class="faculty-grid" data-reveal-stagger>
                    @foreach ($team[$key] as $f)
                        <div class="faculty">
                            <div class="faculty-photo">@if ($f->photo)<img src="{{ media($f->photo) }}" alt="{{ $f->name }}" loading="lazy">@else{{ initials($f->name) }}@endif</div>
                            <h3>@if (Route::has('teachers.show') && $f->url())<a href="{{ $f->url() }}">{{ $f->name }}</a>@else{{ $f->name }}@endif</h3><div class="role">{{ $f->designation }}</div>
                            @if ($f->qualification)<div class="qual">{{ $f->qualification }}</div>@endif
                            @if ($f->bio)<p class="small muted mt-1 mb-0">{{ $f->bio }}</p>@endif
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endforeach

@if ($faqs->isNotEmpty())
    <section class="section">
        <div class="container container-sm">
            <div class="section-head center"><h2>{{ __('Frequently asked questions') }}</h2></div>
            <div class="faq-list">@foreach ($faqs as $f)<details><summary>{{ $f->question }} {!! icon('plus') !!}</summary><div class="answer">{!! nl2br(e($f->answer)) !!}</div></details>@endforeach</div>
        </div>
    </section>
@endif
@if (($branches = \App\Models\Branch::active()->ordered()->get())->isNotEmpty())
<section class="page-body"><div class="container">
    <div class="ml-head"><h2>{{ __('Our branches') }}</h2></div>
    <div class="sv-branches">@foreach ($branches as $b)@include('site.more.branch-card', ['branch' => $b])@endforeach</div>
</div></section>
@endif
@include('site.content.partials.google-reviews')
@endsection
