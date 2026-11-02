{{-- Small prompt above the floating WhatsApp button, opening a chat prefilled with this page. Included once from the site layout. --}}
@php
    $waNumber = preg_replace('/\D/', '', (string) setting('whatsapp'));
    $waOn = $waNumber !== '' && (string) setting('grow_wa_enabled', '1') === '1' && ! request()->routeIs('checkout', 'courses.enroll', 'payment.*');
    if ($waOn) {
        $waCourse = isset($course) && $course instanceof \App\Models\Course ? $course->title : null;
        $waText = str_replace(
            [':page', ':course'],
            [url()->current(), $waCourse ?: trim(html_entity_decode($__env->yieldContent('title'), ENT_QUOTES)) ?: setting('site_name', 'Smart Vision Academy')],
            (string) setting('grow_wa_message', 'Hello, I have a question about admission. Course/page: :course (:page)')
        );
    }
@endphp
@if ($waOn)
@include('site.grow.partials.assets', ['late' => true])
<div x-data="growWa" data-delay="{{ max(3, (int) setting('grow_wa_delay', 12)) }}">
    <div class="grow-wa" x-show="open" style="display:none" role="complementary" aria-label="{{ __('Admission help on WhatsApp') }}">
        <button type="button" class="grow-pop-x" @click="dismiss" aria-label="{{ __('Close') }}">{!! icon('x') !!}</button>
        <strong>{{ __(setting('grow_wa_heading', 'Confused about admission?')) }}</strong>
        <span>{{ __(setting('grow_wa_text', 'Ask us on WhatsApp. We usually reply within an hour, 9 AM to 9 PM.')) }}</span>
        <a href="https://wa.me/{{ $waNumber }}?text={{ rawurlencode($waText) }}" target="_blank" rel="noopener" class="btn btn-sm btn-primary">{!! icon('whatsapp') !!} {{ __('Chat on WhatsApp') }}</a>
    </div>
</div>
@endif
