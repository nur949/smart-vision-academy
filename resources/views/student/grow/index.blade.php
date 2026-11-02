@extends('layouts.student')
@section('title', __('Rewards and installments'))
@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-grow.css') }}?v={{ filemtime(public_path('assets/site/mod-grow.css')) }}">@endpush

@section('dash')
<div class="dash-head"><h1>{{ __('Rewards and installments') }}</h1><a href="{{ route('courses.index') }}" class="btn btn-outline">{{ __('Browse courses') }}</a></div>
@include('site.partials.errors')

@if ($installments->isNotEmpty())
    <div class="panel">
        <h2 style="font-size:1.2rem">{{ __('Installments') }}</h2>
        @foreach ($installments as $rows)
            @php $en = $rows->first()->enrollment; @endphp
            <div class="mt-2">
                <strong>{{ $en->course?->title }}</strong> <code class="small">{{ $en->enrollment_no }}</code>
                @if ($en->suspended_at)<div class="alert alert-warn small mt-1">{{ __('Class access is paused because an installment is overdue. Pay it to open your classes again right away.') }}</div>@endif
                <div class="grow-scroll">
                    <table class="grow-table">
                        <thead><tr><th>#</th><th class="num">{{ __('Amount') }}</th><th>{{ __('Due date') }}</th><th>{{ __('Status') }}</th></tr></thead>
                        <tbody>
                        @foreach ($rows as $i)
                            <tr>
                                <td>{{ num($i->sequence) }}</td>
                                <td class="num">{{ money($i->amount) }}</td>
                                <td>{{ local_date($i->due_date) }}</td>
                                <td>
                                    <span class="tag {{ $i->status === 'paid' ? 'tag-green' : ($i->isOverdue() ? 'tag-red' : ($i->status === 'pending' ? 'tag-blue' : 'tag-orange')) }}">{{ $i->isOverdue() ? __('Overdue') : __(\App\Models\EnrollmentInstallment::STATUSES[$i->status] ?? $i->status) }}</span>
                                    @if ($i->remarks && $i->status === 'unpaid')<div class="small muted">{{ $i->remarks }}</div>@endif
                                </td>
                            </tr>
                            @if ($i->canPay())
                                <tr><td colspan="4">
                                    <div class="grow-pay">
                                        @if ($methods->contains('code', 'sslcommerz'))
                                            <a href="{{ route('student.grow.installments.pay', $i) }}" class="btn btn-primary btn-sm" style="justify-self:start">{{ __('Pay :amount online', ['amount' => money($i->amount)]) }}</a>
                                        @endif
                                        @php $manual = $methods->where('needs_transaction', true); @endphp
                                        @if ($manual->isNotEmpty())
                                            <details>
                                                <summary class="small">{{ __('Paid by bKash, Nagad or bank? Send the details') }}</summary>
                                                <form method="POST" action="{{ route('student.grow.installments.submit', $i) }}" enctype="multipart/form-data" class="grow-pay">
                                                    @csrf
                                                    <div class="small muted">@foreach ($manual as $m){{ $m->name }}: <strong>{{ $m->account_number }}</strong>@if (! $loop->last) · @endif @endforeach</div>
                                                    <div class="form-row">
                                                        <div class="field"><label for="pm-{{ $i->id }}">{{ __('Method') }}</label><select class="select" id="pm-{{ $i->id }}" name="payment_method" required>@foreach ($manual as $m)<option value="{{ $m->code }}">{{ $m->name }}</option>@endforeach</select></div>
                                                        <div class="field"><label for="sn-{{ $i->id }}">{{ __('Sender number') }}</label><input class="input" id="sn-{{ $i->id }}" name="sender_number" required inputmode="tel" maxlength="30"></div>
                                                    </div>
                                                    <div class="form-row">
                                                        <div class="field"><label for="tx-{{ $i->id }}">{{ __('Transaction ID') }}</label><input class="input" id="tx-{{ $i->id }}" name="transaction_id" required maxlength="80" style="text-transform:uppercase"></div>
                                                        <div class="field"><label for="pp-{{ $i->id }}">{{ __('Screenshot (optional)') }}</label><input type="file" class="input" id="pp-{{ $i->id }}" name="payment_proof" accept="image/*"></div>
                                                    </div>
                                                    <button class="btn btn-primary btn-sm" style="justify-self:start">{{ __('Send payment details') }}</button>
                                                </form>
                                            </details>
                                        @endif
                                    </div>
                                </td></tr>
                            @endif
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach
    </div>
@endif

<div class="panel">
    <h2 style="font-size:1.2rem">{{ __('Account credit') }}</h2>
    <p class="mb-2">{{ __('Balance') }}: <strong>{{ money($balance) }}</strong>. {{ __('Credit lowers the fee of your next course. Tick "Use my account credit" on the admission form.') }}</p>
    @if ($ledger->isNotEmpty())
        <div class="grow-scroll">
            <table class="grow-table">
                <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Details') }}</th><th class="num">{{ __('Amount') }}</th></tr></thead>
                <tbody>
                @foreach ($ledger as $c)
                    <tr><td>{{ local_date($c->created_at) }}</td><td>{{ __($c->typeLabel()) }}@if ($c->note)<div class="small muted">{{ $c->note }}</div>@endif</td><td class="num">{{ $c->amount < 0 ? '-' : '+' }}{{ money(abs((float) $c->amount)) }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

@if ($code)
    @php
        $shareText = __('I study at :site. Use my code :code when you apply for a course and get :amount off: :url', [
            'site' => setting('site_name', 'Smart Vision Academy'), 'code' => $code->code, 'url' => route('courses.index'),
            'amount' => setting('grow_referral_discount_type', 'fixed') === 'percent' ? num((float) setting('grow_referral_discount', 500)).'%' : money(setting('grow_referral_discount', 500)),
        ]);
    @endphp
    <div class="panel">
        <h2 style="font-size:1.2rem">{{ __('Invite a friend') }}</h2>
        <p>{{ __('Your friend gets a discount on their admission. You get :amount credit when their admission is approved.', ['amount' => money(setting('grow_referral_reward', 500))]) }}</p>
        <div class="grow-code mt-1">
            <code>{{ $code->code }}</code>
            <a href="https://wa.me/?text={{ rawurlencode($shareText) }}" target="_blank" rel="noopener" class="btn btn-sm btn-primary">{!! icon('whatsapp') !!} {{ __('Share on WhatsApp') }}</a>
        </div>
        @if ($referrals->isNotEmpty())
            <div class="grow-scroll mt-2">
                <table class="grow-table">
                    <thead><tr><th>{{ __('Friend') }}</th><th>{{ __('Course') }}</th><th>{{ __('Status') }}</th><th class="num">{{ __('Your reward') }}</th></tr></thead>
                    <tbody>
                    @foreach ($referrals as $r)
                        <tr><td>{{ $r->referee?->name }}</td><td>{{ $r->enrollment?->course?->title }}</td><td>{{ __(\App\Models\Referral::STATUSES[$r->status] ?? $r->status) }}</td><td class="num">{{ money($r->reward_amount) }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endif

@if ($groups->isNotEmpty())
    <div class="panel">
        <h2 style="font-size:1.2rem">{{ __('Group admissions') }}</h2>
        <div class="grow-scroll">
            <table class="grow-table">
                <thead><tr><th>{{ __('Code') }}</th><th>{{ __('Course') }}</th><th class="num">{{ __('Members') }}</th><th>{{ __('Status') }}</th></tr></thead>
                <tbody>
                @foreach ($groups as $g)
                    <tr>
                        <td><code>{{ $g->code }}</code></td>
                        <td>@if ($g->course)<a href="{{ route('courses.show', $g->course->slug) }}">{{ $g->course->title }}</a>@endif</td>
                        <td class="num">{{ num($g->active_count) }} / {{ num($g->min_size) }}</td>
                        <td>{{ $g->completed_at ? __(':p% discount unlocked', ['p' => num((float) $g->discount_percent)]) : __('Waiting for :n more', ['n' => num(max(0, $g->min_size - $g->active_count))]) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
