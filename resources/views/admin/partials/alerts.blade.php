@if (session('success'))
    <div class="alert alert-success alert-dismissible" role="alert">
        <div class="d-flex gap-2 align-items-center">{!! icon('check-circle') !!} <div>{{ session('success') }}</div></div>
        <a class="btn-close" data-bs-dismiss="alert" aria-label="Close"></a>
    </div>
@endif
@if (session('error'))
    <div class="alert alert-danger alert-dismissible" role="alert">
        <div class="d-flex gap-2 align-items-center">{!! icon('alert') !!} <div>{{ session('error') }}</div></div>
        <a class="btn-close" data-bs-dismiss="alert" aria-label="Close"></a>
    </div>
@endif
@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        <div class="fw-semibold mb-1">Please fix the following:</div>
        <ul class="mb-0 ps-3">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
