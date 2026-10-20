{{-- Horizontal card carousel: swipe on touch, arrows on desktop. $type = course | book --}}
<div class="ml-carousel {{ $type === 'book' ? 'is-books' : '' }}" data-carousel>
    <button type="button" class="ml-arrow prev" data-prev aria-label="{{ __('Previous') }}">{!! icon('chevron-left') !!}</button>
    <div class="ml-track" data-track>
        @foreach ($items as $item)
            <div class="ml-item">
                @if ($type === 'book')
                    @include('site.partials.book-card', ['book' => $item])
                @else
                    @include('site.partials.course-card', ['course' => $item])
                @endif
            </div>
        @endforeach
    </div>
    <button type="button" class="ml-arrow next" data-next aria-label="{{ __('Next') }}">{!! icon('chevron-right') !!}</button>
</div>
