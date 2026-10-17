@extends('layouts.site')
@section('title', 'Enroll: '.$course->title)
@push('robots')<meta name="robots" content="noindex">@endpush

@section('content')
@include('site.partials.page-hero', [
    'crumbs' => ['Coaching' => route('courses.index'), $course->title => route('courses.show', $course->slug), 'Admission' => null],
    'kicker' => 'Admission form',
    'title' => $course->title,
    'text' => 'Fill in your details and payment information. Your classes open after we verify the payment.',
])

<section class="page-body">
    <div class="container cart-layout">
        <form method="POST" action="{{ route('courses.enroll.submit', $course->slug) }}" enctype="multipart/form-data" class="form-card">
            @csrf
            @include('site.partials.errors')
            @if (setting('enrollment_note'))<div class="alert alert-info">{!! nl2br(e(setting('enrollment_note'))) !!}</div>@endif

            <h2 style="font-size:1.25rem">1. Your details</h2>
            <div class="form-row">
                <div class="field"><label for="name">Full name <span class="req">*</span></label><input class="input" id="name" name="name" value="{{ old('name', $user->name) }}" required></div>
                <div class="field"><label for="phone">Mobile number <span class="req">*</span></label><input class="input" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" required inputmode="tel" placeholder="01XXXXXXXXX"></div>
            </div>
            <div class="form-row">
                <div class="field"><label for="father_name">Father's or guardian's name</label><input class="input" id="father_name" name="father_name" value="{{ old('father_name') }}"></div>
                <div class="field"><label for="guardian_phone">Guardian mobile</label><input class="input" id="guardian_phone" name="guardian_phone" value="{{ old('guardian_phone') }}" inputmode="tel"></div>
            </div>

            <h2 style="font-size:1.25rem" class="mt-3">2. Academic information</h2>
            <div class="form-row">
                <div class="field"><label for="institution">Institution <span class="req">*</span></label><input class="input" id="institution" name="institution" value="{{ old('institution', $user->institution) }}" required placeholder="Nursing college or institute"></div>
                <div class="field"><label for="programme">Current programme</label><input class="input" id="programme" name="programme" value="{{ old('programme', $course->programme?->name) }}" placeholder="Diploma in Nursing Science and Midwifery"></div>
            </div>
            <div class="form-row">
                <div class="field"><label for="session">Session / year</label><input class="input" id="session" name="session" value="{{ old('session') }}" placeholder="2023-24 or 3rd year"></div>
                <div class="field">
                    <label for="district">District</label>
                    <select class="select" id="district" name="district"><option value="">Choose district</option>@foreach (\App\Models\Taxonomy::DISTRICTS as $d)<option @selected(old('district', $user->district) === $d)>{{ $d }}</option>@endforeach</select>
                </div>
            </div>
            <div class="form-row">
                <div class="field"><label for="bnmc_reg_no">BNMC registration no. @if ($course->needs_bnmc)<span class="req">*</span>@endif</label><input class="input" id="bnmc_reg_no" name="bnmc_reg_no" value="{{ old('bnmc_reg_no', $user->bnmc_reg_no) }}" @required($course->needs_bnmc)></div>
                <div class="field"><label for="bnmc_reg_date">BNMC registration date</label><input type="date" class="input" id="bnmc_reg_date" name="bnmc_reg_date" value="{{ old('bnmc_reg_date') }}"></div>
            </div>
            <div class="field"><label for="address">Address</label><textarea class="textarea" id="address" name="address" rows="2" style="min-height:70px">{{ old('address', $user->address) }}</textarea></div>
            @php $modeOpts = $course->mode === 'hybrid' ? ['online' => 'Online', 'offline' => 'Offline (campus)'] : [$course->mode => \App\Models\Taxonomy::COURSE_MODES[$course->mode] ?? 'Online']; @endphp
            <div class="field">
                <label for="mode">How will you attend? <span class="req">*</span></label>
                <select class="select" id="mode" name="mode" required>
                    @foreach ($modeOpts as $k => $v)<option value="{{ $k }}" @selected(old('mode', array_key_first($modeOpts)) === $k)>{{ $v }}</option>@endforeach
                </select>
            </div>
            @if ($branches->isNotEmpty())
                <div class="field">
                    <label for="branch_id">Branch / campus</label>
                    <select class="select" id="branch_id" name="branch_id">
                        <option value="">Any branch</option>
                        @foreach ($branches as $br)<option value="{{ $br->id }}" @selected(old('branch_id') == $br->id)>{{ $br->label() }}</option>@endforeach
                    </select>
                    <div class="hint">Choose your campus for offline classes.</div>
                </div>
            @endif
            @if ($course->openBatches->isNotEmpty())
                <div class="field">
                    <label for="batch_id">Preferred batch</label>
                    <select class="select" id="batch_id" name="batch_id">
                        <option value="">Any batch</option>
                        @foreach ($course->openBatches as $b)<option value="{{ $b->id }}" @selected(old('batch_id') == $b->id)>{{ $b->name }}{{ $b->schedule ? ' ('.$b->schedule.')' : '' }}</option>@endforeach
                    </select>
                    <div class="hint">The admission team confirms your batch when they approve.</div>
                </div>
            @endif

            @unless ($course->isFree())
                <h2 style="font-size:1.25rem" class="mt-3">3. Payment</h2>
                @if ($methods->isEmpty())
                    <div class="alert alert-warn">Online payment details are not set up yet. Please call {{ setting('phone') }} to complete admission.</div>
                @else
                    @include('site.partials.payment-fields', ['methods' => $methods, 'amount' => $course->price(), 'withAmount' => true])
                @endif
            @endunless

            <div class="field mt-2"><label for="note">Anything we should know?</label><textarea class="textarea" id="note" name="note" rows="2" style="min-height:70px">{{ old('note') }}</textarea></div>
            <label class="check mb-3"><input type="checkbox" name="agree" value="1" required @checked(old('agree'))> <span>I confirm the information above is correct. I understand classes open after payment verification.</span></label>
            <button class="btn btn-accent btn-lg btn-block">Submit application {!! icon('arrow-right') !!}</button>
        </form>

        <aside class="summary-card">
            <h3>Course summary</h3>
            <div style="display:flex;gap:.8rem;align-items:center;margin-bottom:1rem">
                <span class="res-icon" style="background:var(--teal-soft);color:var(--teal)">{!! icon('graduation') !!}</span>
                <strong style="color:var(--ink);line-height:1.35">{{ $course->title }}</strong>
            </div>
            <div class="sum-row"><span>Course fee</span><span>{{ money($course->fee) }}</span></div>
            @if ($course->hasDiscount())<div class="sum-row"><span>Discount</span><span>-{{ money($course->fee - $course->price()) }}</span></div>@endif
            <div class="sum-row total"><span>To pay</span><span>{{ money($course->price()) }}</span></div>
            <ul class="include-list">
                <li>{!! icon('check-circle') !!} You get an Enrollment ID right away</li>
                <li>{!! icon('check-circle') !!} We verify the transaction, usually within a few hours</li>
                <li>{!! icon('check-circle') !!} You can fix payment details if we ask for a correction</li>
            </ul>
        </aside>
    </div>
</section>
@endsection
