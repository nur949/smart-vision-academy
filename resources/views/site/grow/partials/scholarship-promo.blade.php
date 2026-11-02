{{-- Scholarship test promo. Shows only when the exam module provides the route. --}}
@if (\Illuminate\Support\Facades\Route::has('exampro.scholarship') && (string) setting('grow_scholarship_enabled', '1') === '1')
@include('site.grow.partials.assets')
<div class="grow-promo">
    <div>
        <strong>{{ __(setting('grow_scholarship_heading', 'Sit the free scholarship test')) }}</strong>
        <span>{{ __(setting('grow_scholarship_text', 'Score well and get a fee waiver on your next coaching course.')) }}</span>
    </div>
    <a href="{{ route('exampro.scholarship') }}" class="btn btn-primary">{{ __('See test dates') }} {!! icon('arrow-right') !!}</a>
</div>
@endif
