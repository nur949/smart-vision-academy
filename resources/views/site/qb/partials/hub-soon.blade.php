@if ($items->isNotEmpty())
    <div class="qh-soon">
        <span class="qh-soon-h">{{ __('No papers yet') }}</span>
        <ul>
            @foreach ($items as [$name, $includes])
                <li><span>{{ $name }}</span>@if ($includes)<small>{{ $includes }}</small>@endif</li>
            @endforeach
        </ul>
    </div>
@endif
