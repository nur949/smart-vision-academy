@if ($errors->any())
    <div class="alert alert-error" role="alert">
        <strong>{{ __('Please check the form.') }}</strong>
        <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif
