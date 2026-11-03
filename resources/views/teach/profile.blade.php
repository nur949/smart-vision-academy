@extends('teach.layout')
@section('title', __('My public profile'))
@php
    $p = $profile;
    $val = fn (string $field, $fallback = null) => old($field, $p?->{$field} ?? $fallback);
    $lines = fn (string $field) => old($field, implode("\n", $p?->{$field} ?? []));
    $live = $p && $p->hasProfile();
@endphp
@section('actions')
    @if ($live)<a href="{{ $p->url() }}" class="btn btn-outline-secondary" target="_blank" rel="noopener">{!! icon('arrow-up-right') !!} {{ __('View public profile') }}</a>@endif
@endsection

@section('content')
<div class="row row-cards">
    <div class="col-lg-8">
        <form method="POST" action="{{ route('teach.profile.update') }}" enctype="multipart/form-data" class="card">
            @csrf @method('PUT')
            <div class="card-header"><h3 class="card-title">{{ __('Basic details') }}</h3></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label required" for="pf_name">{{ __('Name') }}</label>
                        <input class="form-control @error('name') is-invalid @enderror" id="pf_name" name="name" value="{{ $val('name', $me->name) }}" required maxlength="120">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="pf_designation">{{ __('Designation') }}</label>
                        <input class="form-control @error('designation') is-invalid @enderror" id="pf_designation" name="designation" value="{{ $val('designation', $me->designation) }}" maxlength="160" placeholder="{{ __('Senior Staff Nurse, Instructor') }}">
                        @error('designation')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-8">
                        <label class="form-label" for="pf_qualification">{{ __('Qualification') }}</label>
                        <input class="form-control @error('qualification') is-invalid @enderror" id="pf_qualification" name="qualification" value="{{ $val('qualification') }}" maxlength="200" placeholder="{{ __('B.Sc in Nursing, MPH') }}">
                        @error('qualification')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="pf_years">{{ __('Years of experience') }}</label>
                        <input type="number" class="form-control @error('experience_years') is-invalid @enderror" id="pf_years" name="experience_years" value="{{ $val('experience_years') }}" min="0" max="60" inputmode="numeric">
                        @error('experience_years')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="pf_subjects">{{ __('Subjects') }}</label>
                        <input class="form-control @error('subjects') is-invalid @enderror" id="pf_subjects" name="subjects" value="{{ $val('subjects') }}" maxlength="255" placeholder="{{ __('Anatomy, Midwifery, Pharmacology') }}">
                        <div class="form-hint">{{ __('Separate with commas. Visitors filter teachers by these.') }}</div>
                        @error('subjects')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="pf_bio">{{ __('Short profile') }}</label>
                        <textarea class="form-control @error('bio') is-invalid @enderror" id="pf_bio" name="bio" rows="3" maxlength="400">{{ $val('bio', $me->bio) }}</textarea>
                        <div class="form-hint">{{ __('Two or three lines, shown at the top of your profile and on the home page.') }}</div>
                        @error('bio')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="pf_photo">{{ __('Photo') }}</label>
                        <div class="d-flex align-items-center gap-3">
                            <img id="pf_photo_preview" src="{{ $p?->photo ? media($p->photo) : '' }}" alt="" class="rounded {{ $p?->photo ? '' : 'd-none' }}" width="64" height="80" style="object-fit:cover">
                            <input type="file" class="form-control @error('photo') is-invalid @enderror" id="pf_photo" name="photo" accept="image/jpeg,image/png,image/webp" data-preview="pf_photo_preview">
                        </div>
                        <div class="form-hint">{{ __('A clear portrait, JPG, PNG or WebP, up to 4 MB.') }}</div>
                        @error('photo')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>

            <div class="card-header border-top"><h3 class="card-title">{{ __('Full profile') }}</h3></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label" for="pf_about">{{ __('About you') }}</label>
                        <textarea class="form-control @error('about') is-invalid @enderror" id="pf_about" name="about" rows="7" maxlength="5000">{{ $val('about') }}</textarea>
                        <div class="form-hint">{{ __('Your work, how you teach and who you help. Leave a blank line between paragraphs.') }}</div>
                        @error('about')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    @foreach ([
                        'expertise' => [__('Teaches best'), __('One per line, for example: BNMC licensing MCQ.')],
                        'experience' => [__('Experience'), __('One per line, newest first, for example: Senior Staff Nurse, Dhaka Medical College Hospital, 2015 to now.')],
                        'education' => [__('Education'), __('One per line.')],
                        'achievements' => [__('Achievements'), __('One per line.')],
                    ] as $field => [$label, $hint])
                        <div class="col-md-6">
                            <label class="form-label" for="pf_{{ $field }}">{{ $label }}</label>
                            <textarea class="form-control @error($field) is-invalid @enderror" id="pf_{{ $field }}" name="{{ $field }}" rows="4">{{ $lines($field) }}</textarea>
                            <div class="form-hint">{{ $hint }}</div>
                            @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="card-header border-top"><h3 class="card-title">{{ __('Links') }}</h3></div>
            <div class="card-body">
                <div class="row g-3">
                    @foreach (\App\Models\TeamMember::SOCIALS as $field => $label)
                        <div class="col-md-6">
                            <label class="form-label" for="pf_{{ $field }}">{{ $label }}</label>
                            <input type="url" class="form-control @error($field) is-invalid @enderror" id="pf_{{ $field }}" name="{{ $field }}" value="{{ $val($field) }}" maxlength="255" placeholder="https://">
                            @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="card-footer d-flex justify-content-end">
                <button class="btn btn-primary">{{ __('Save profile') }}</button>
            </div>
        </form>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-body">
                <h3 class="card-title mb-2">{{ __('Profile status') }}</h3>
                @if ($live)
                    <span class="badge bg-green-lt mb-2">{{ __('Published') }}</span>
                    <p class="text-secondary small mb-0">{{ __('Visitors can see your profile. Changes you save show straight away.') }}</p>
                @elseif ($p)
                    <span class="badge bg-yellow-lt mb-2">{{ __('Waiting to be published') }}</span>
                    <p class="text-secondary small mb-0">{{ __('The office reviews new profiles and publishes them from Faculty and team.') }}</p>
                @else
                    <span class="badge bg-secondary-lt mb-2">{{ __('Not created yet') }}</span>
                    <p class="text-secondary small mb-0">{{ __('Fill in the form and save. The office publishes your profile after a quick review.') }}</p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
