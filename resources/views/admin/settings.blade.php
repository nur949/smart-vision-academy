@extends('layouts.admin')
@section('title', 'Site settings')
@section('pretitle', $group['title'])

@section('content')
<div class="row row-cards">
    <div class="col-lg-3">
        <div class="card">
            <div class="list-group list-group-flush settings-nav p-2">
                @foreach ($groups as $key => $g)
                    <a href="{{ route('admin.settings', $key) }}" class="list-group-item list-group-item-action {{ $key === $current ? 'active' : '' }}">{!! icon($g['icon']) !!} {{ $g['title'] }}</a>
                @endforeach
                <a href="{{ route('admin.resource.index', 'payment-methods') }}" class="list-group-item list-group-item-action">{!! icon('wallet') !!} Payment methods</a>
            </div>
        </div>
        @if ($current === 'email')
            <form method="POST" action="{{ route('admin.settings.mail-test') }}" class="card mt-3">
                @csrf
                <div class="card-body">
                    <div class="form-section-title">Send a test email</div>
                    <input type="email" name="to" class="form-control mb-2" placeholder="you@example.com" required>
                    <button class="btn btn-outline-primary w-100 justify-content-center">Send test</button>
                    <div class="form-hint">Mailer now: <code>{{ config('mail.default') }}</code>. SMTP details live in the server .env file.</div>
                </div>
            </form>
        @endif
    </div>
    <div class="col-lg-9">
        <form method="POST" action="{{ route('admin.settings.update', $current) }}" enctype="multipart/form-data">
            @csrf @method('PUT')

            @if (isset($group['fields']))
                <div class="card">
                    <div class="card-body">
                        @foreach ($group['fields'] as $name => $field)
                            @include('admin.partials.field', ['name' => $name, 'field' => $field, 'value' => $values[$name] ?? ($field['default'] ?? null)])
                        @endforeach
                    </div>
                </div>
            @else
                @foreach ($group['sections'] as $sKey => $section)
                    <div class="card mb-2">
                        <div class="card-header" role="button" data-bs-toggle="collapse" data-bs-target="#sec-{{ $sKey }}">
                            <h3 class="card-title d-flex align-items-center gap-2 w-100">
                                {{ $section['label'] }}
                                <span class="ms-auto text-secondary">{!! icon('chevron-down') !!}</span>
                            </h3>
                        </div>
                        <div id="sec-{{ $sKey }}" class="collapse {{ $loop->first ? 'show' : '' }}">
                            <div class="card-body">
                                @foreach ($section['fields'] as $name => $field)
                                    @include('admin.partials.field', ['name' => $name, 'field' => $field, 'value' => $values[$name] ?? ($field['default'] ?? null)])
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endforeach
            @endif

            <div class="sticky-actions mt-3">
                <button class="btn btn-primary">{!! icon('check') !!} Save {{ strtolower($group['title']) }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
