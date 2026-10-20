<article class="sv-branch">
<h3>{{ $branch->label() }}</h3>
@if ($branch->address)<p>{!! icon('map-pin') !!} {{ $branch->address }}</p>@endif
@if ($branch->hours)<p>{!! icon('clock') !!} {{ $branch->hours }}</p>@endif
<div class="sv-link-act">
@if ($branch->phone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $branch->phone) }}" class="btn btn-primary btn-sm">{!! icon('phone') !!} Call</a>@endif
@if ($branch->email)<a href="mailto:{{ $branch->email }}" class="btn btn-outline btn-sm">{!! icon('mail') !!} Email</a>@endif
@if ($branch->map_url)<a href="{{ $branch->map_url }}" target="_blank" rel="noopener" class="btn btn-outline btn-sm">{!! icon('map-pin') !!} Map</a>@endif
</div>
</article>
