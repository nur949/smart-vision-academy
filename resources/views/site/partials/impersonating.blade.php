@if (session()->has(\App\Http\Controllers\Admin\ImpersonationController::SESSION_KEY) && auth()->check())
    <div class="imp-bar" role="status">
        <span>{!! icon('eye') !!} {{ __('You are signed in as :name', ['name' => auth()->user()->name]) }}</span>
        <form method="POST" action="{{ route('admin.impersonate.stop') }}">@csrf<button type="submit">{!! icon('arrow-left') !!} {{ __('Back to admin') }}</button></form>
    </div>
@endif
