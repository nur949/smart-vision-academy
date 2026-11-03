{{-- PDF shown page by page (works on phones, unlike a PDF in an iframe). Pass src; pass download only when downloading is allowed. --}}
<div class="pdfv {{ $class ?? '' }}" data-pdf="{{ $src }}" @if (! empty($download)) data-pdf-download="{{ $download }}" @endif role="document" aria-label="{{ $title ?? __('PDF') }}">
    <div class="pdfv-bar"><span class="pdfv-info">{{ __('Loading PDF...') }}</span></div>
    <noscript><a href="{{ $download ?? $src }}" target="_blank" rel="noopener">{{ __('Open the PDF') }}</a></noscript>
</div>
@once
    @push('scripts')<script src="{{ asset('assets/site/pdf-viewer.js') }}?v={{ filemtime(public_path('assets/site/pdf-viewer.js')) }}" defer></script>@endpush
@endonce
