@extends('layouts.student')
@section('title', __('Application :no', ['no' => $enrollment->enrollment_no]))

@section('dash')
<div class="dash-head"><div><span class="kicker">{{ __('Application') }}</span><h1>{{ $enrollment->course->label() }}</h1></div></div>

<div class="panel">
    <div class="sum-row"><span>{{ __('Enrollment ID') }}</span><strong><code>{{ $enrollment->enrollment_no }}</code></strong></div>
    <div class="sum-row"><span>{{ __('Status') }}</span><span class="tag {{ $enrollment->status === 'correction' ? 'tag-orange' : 'tag-blue' }}">{{ __($enrollment->statusLabel()) }}</span></div>
    <div class="sum-row"><span>{{ __('Course fee') }}</span><span>{{ money($enrollment->course->price()) }}</span></div>
    <div class="sum-row"><span>{{ __('Submitted payment') }}</span><span>{{ money($enrollment->amount) }} · {{ strtoupper((string) $enrollment->payment_method) }} · {{ $enrollment->transaction_id ?: '-' }}</span></div>
    <div class="sum-row"><span>{{ __('Applied') }}</span><span>{{ local_date($enrollment->created_at, 'd M Y, h:i A') }}</span></div>
    @if ($enrollment->remarks)<div class="alert alert-warn mt-2 mb-0">{{ __('Message from the admission team: :msg', ['msg' => $enrollment->remarks]) }}</div>@endif
</div>

@if ($enrollment->isEditable())
    <form method="POST" action="{{ route('student.enrollments.update', $enrollment) }}" enctype="multipart/form-data" class="panel">
        @csrf @method('PUT')
        <div class="panel-head"><h2>{{ $enrollment->status === 'correction' ? __('Correct your payment details') : __('Update payment details') }}</h2></div>
        @include('site.partials.errors')
        @include('site.partials.payment-fields', ['methods' => $methods, 'amount' => $enrollment->course->price(), 'withAmount' => true, 'default' => $enrollment->payment_method])
        <div class="field"><label for="note">{{ __('Note to the admission team') }}</label><textarea class="textarea" id="note" name="note" rows="2" style="min-height:60px">{{ old('note') }}</textarea></div>
        <button class="btn btn-accent">{!! icon('send') !!} {{ __('Send for verification') }}</button>
    </form>
@endif
@endsection
