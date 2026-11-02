@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Nurse salary scale in Bangladesh'))
@section('description', __('Grade and basic pay of Senior Staff Nurse, Midwife and Nursing Supervisor posts under the National Pay Scale 2015.'))
@include('site.content.partials.assets')
@php
    $govt = $scales->get('govt', collect());
    $ssn = $govt->first(fn ($s) => str_contains(strtolower($s->title), 'senior staff nurse'));
    $faqs = [];
    if ($ssn && $ssn->basic_min) {
        $faqs[] = [
            __('What is the salary of a Senior Staff Nurse?'),
            __('A Senior Staff Nurse is a :grade post. Basic pay starts at Tk :min and can rise to Tk :max over the years under the :ref. Allowances are paid on top of the basic, so the monthly amount you receive is higher than the basic pay.', ['grade' => $ssn->grade, 'min' => num(number_format($ssn->basic_min)), 'max' => num(number_format((int) $ssn->basic_max)), 'ref' => $ssn->scale_reference ?: 'National Pay Scale 2015']),
        ];
    }
    $faqs[] = [__('What do government nurses get on top of the basic pay?'), __('House rent allowance (a share of basic pay that depends on where you are posted), medical allowance, two festival bonuses and the Bangla New Year allowance. Basic pay rises by a yearly increment until the top of the scale.')];
    $faqs[] = [__('How do I become a Senior Staff Nurse?'), __('Finish a Diploma in Nursing Science and Midwifery or a BSc in Nursing, pass the BNMC licensing exam, and then apply when the recruitment circular comes out. Recruitment has been run through BPSC; check the latest circular for the exact process.')];
    $faqs[] = [__('Is this salary list up to date?'), __('It follows the National Pay Scale 2015. A new pay scale or special benefit can change the numbers, so always check the latest government gazette.')];
    $ld = ['@'.'context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqs)];
@endphp
@push('head')
<script type="application/ld+json" nonce="{{ $cspNonce ?? '' }}">{!! json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Nurse salary' => null], 'title' => 'Nurse salary scale', 'text' => 'Grade and basic pay of government nursing posts in Bangladesh.'])
<section class="page-body"><div class="container">
    @foreach (\App\Models\SalaryScale::SECTORS as $key => $label)
        @continue(! $scales->has($key))
        <h2 class="ct-sub">{{ __($label) }}</h2>
        <div class="ct-table-wrap">
            <table class="ct-table">
                <thead><tr><th scope="col">{{ __('Post') }}</th><th scope="col">{{ __('Grade') }}</th><th scope="col" class="num">{{ __('Basic pay (Tk)') }}</th><th scope="col">{{ __('Reference') }}</th></tr></thead>
                <tbody>
                    @foreach ($scales[$key] as $s)
                        <tr>
                            <th scope="row">{{ $s->label() }}@if ($s->notes)<small class="muted">{{ __($s->notes) }}</small>@endif</th>
                            <td>{{ $s->grade ? __($s->grade) : '-' }}</td>
                            <td class="num">{{ $s->payRange() ?: '-' }}</td>
                            <td>{{ $s->scale_reference ? __($s->scale_reference) : '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endforeach
    @if ($scales->isEmpty())
        <div class="empty">{!! icon('wallet') !!}<h3>{{ __('Salary list coming soon') }}</h3></div>
    @endif

    <p class="ct-disclaimer muted small">{!! icon('alert') !!} {{ __('Figures follow the National Pay Scale 2015. Check the latest government gazette before you rely on them.') }}</p>

    <div class="ct-split">
        <section>
            <h2 class="ct-sub">{{ __('Common questions') }}</h2>
            <div class="faq-list">
                @foreach ($faqs as [$q, $a])<details><summary>{{ $q }} {!! icon('plus') !!}</summary><div class="answer">{{ $a }}</div></details>@endforeach
            </div>
        </section>
        <aside class="ct-cta">
            <h2>{{ __('Preparing for a nursing job exam?') }}</h2>
            <p>{{ __('Our Senior Staff Nurse and BNMC courses follow the recent question patterns, with live classes and model tests.') }}</p>
            <a href="{{ route('courses.index') }}" class="btn btn-primary">{{ __('See courses') }} {!! icon('arrow-right') !!}</a>
            <a href="{{ route('examcal.index') }}" class="btn btn-outline">{{ __('Exam calendar') }}</a>
        </aside>
    </div>

    @if ($courses->isNotEmpty())
        <h2 class="ct-sub">{{ __('Related courses') }}</h2>
        <div class="course-grid">@foreach ($courses as $course)@include('site.partials.course-card', ['course' => $course])@endforeach</div>
    @endif
</div></section>
@endsection
