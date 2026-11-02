{{-- Must sit OUTSIDE the admission form (no nested forms); the button in enroll-offers targets it by id. --}}
@if (! $course->isFree() && \App\Services\Grow\Offers::on('group'))
    <form method="POST" action="{{ route('grow.groups.store') }}" id="grow-group-form" hidden>@csrf<input type="hidden" name="course" value="{{ $course->slug }}"></form>
@endif
