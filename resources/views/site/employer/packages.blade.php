@extends('layouts.site')
@section('body_class', 'pg-info pg-jobs')
@section('title', __('Job post packages'))
@push('robots')<meta name="robots" content="noindex">@endpush

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Employer portal' => route('employer.dashboard'), 'Job post packages' => null], 'title' => 'Job post *packages*', 'text' => 'Buy job posts once, use them any time before they expire.'])
@include('site.employer._nav')

<section class="page-body">
    <div class="container">
        @if (! \App\Models\Employer::paidPosting())
            <div class="empty">{!! icon('gift') !!}<h3>{{ __('Posting jobs is free right now') }}</h3><p>{{ __('You do not need a package. Post your jobs from My jobs.') }} <a href="{{ route('employer.jobs.create') }}">{{ __('Post a job') }}</a></p></div>
        @else
            <div class="ep-stats">
                <div><b>{{ num($employer->availablePosts()) }}</b><span>{{ __('Job posts left') }}</span></div>
                <div><b>{{ num($employer->availableFeatured()) }}</b><span>{{ __('Featured posts left') }}</span></div>
                <div><b>{{ $employer->credits_expire_on ? local_date($employer->credits_expire_on) : '-' }}</b><span>{{ __('Valid until') }}</span></div>
            </div>

            <form method="POST" action="{{ route('employer.packages.buy') }}" class="jb-apply-form">
                @csrf
                @if ($errors->any())<div class="flash flash-error" role="alert">{!! icon('alert') !!} <span>{{ $errors->first() }}</span></div>@endif
                <div class="ep-packs" role="radiogroup" aria-label="{{ __('Choose a package') }}">
                    @forelse ($packages as $p)
                        <label class="ep-pack">
                            <input type="radio" name="package" value="{{ $p->id }}" required @checked(old('package') == $p->id || ($loop->first && ! old('package')))>
                            <span class="ep-pack-name">{{ $p->label() }}</span>
                            <span class="ep-pack-price">{{ money($p->price) }}</span>
                            <span class="ep-pack-meta">{{ __(':n job posts', ['n' => num($p->post_credits)]) }}@if ($p->featured_credits) · {{ __(':n featured', ['n' => num($p->featured_credits)]) }}@endif · {{ __('valid :d days', ['d' => num($p->validity_days)]) }}</span>
                            @if ($p->description)<span class="ep-pack-desc">{{ $p->description }}</span>@endif
                        </label>
                    @empty
                        <p class="jb-muted">{{ __('No packages are on sale yet. Please contact the Academy.') }}</p>
                    @endforelse
                </div>

                @if ($packages->isNotEmpty())
                    <div class="jb-block">
                        <h2>{{ __('Pay and send the transaction ID') }}</h2>
                        <div class="ep-methods-pay">
                            @foreach ($methods as $m)
                                <label class="cf-opt">
                                    <input type="radio" name="payment_method" value="{{ $m->code }}" required @checked(old('payment_method', $methods->first()->code) === $m->code)>
                                    <span>@if ($m->logo)<img src="{{ media($m->logo) }}" alt="" width="48" height="24" loading="lazy">@endif <b>{{ __($m->name) }}</b> {{ $m->account_number }}@if ($m->account_type) ({{ __($m->account_type) }})@endif</span>
                                </label>
                            @endforeach
                        </div>
                        <div class="jb-form-grid">
                            <label class="field"><span>{{ __('Number or account you paid from') }} *</span><input name="sender_number" class="input" required maxlength="20" inputmode="tel" value="{{ old('sender_number') }}"></label>
                            <label class="field"><span>{{ __('Transaction ID') }} *</span><input name="transaction_id" class="input" required maxlength="60" value="{{ old('transaction_id') }}" autocomplete="off"></label>
                        </div>
                        <button class="btn btn-primary">{{ __('Submit payment') }}</button>
                        <p class="jb-muted small">{{ __('We add the job posts as soon as we confirm the payment.') }}</p>
                    </div>
                @endif
            </form>

            @if ($orders->isNotEmpty())
                <h2 class="jb-h2">{{ __('Payments') }}</h2>
                <div class="ep-table-wrap">
                    <table class="ep-table">
                        <thead><tr><th>{{ __('Reference') }}</th><th>{{ __('Package') }}</th><th class="num">{{ __('Amount') }}</th><th>{{ __('Status') }}</th><th>{{ __('Date') }}</th></tr></thead>
                        <tbody>
                        @foreach ($orders as $o)
                            <tr>
                                <td data-label="{{ __('Reference') }}"><code>{{ $o->reference }}</code></td>
                                <td data-label="{{ __('Package') }}">{{ $o->package_name }}</td>
                                <td data-label="{{ __('Amount') }}" class="num">{{ money($o->amount) }}</td>
                                <td data-label="{{ __('Status') }}"><span class="jb-status jb-status-{{ $o->status === 'paid' ? 'selected' : ($o->status === 'pending' ? 'interview' : 'withdrawn') }}">{{ __(\App\Models\EmployerOrder::STATUSES[$o->status] ?? $o->status) }}</span></td>
                                <td data-label="{{ __('Date') }}">{{ local_date($o->created_at) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @endif
    </div>
</section>
@endsection
