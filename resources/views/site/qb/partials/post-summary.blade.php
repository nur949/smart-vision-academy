{{-- Institution x year paper counts for one post. $cellUrl(institution slug, year|null) builds each link. --}}
<div class="qx-summary">
    <h2>{{ __(':post papers by institution and year', ['post' => $postName]) }}</h2>
    <div class="qx-scroll">
        <table>
            <thead><tr><th scope="col">{{ __('Institution') }}</th>@foreach ($summary['years'] as $y)<th scope="col" class="num">{{ num($y) }}</th>@endforeach<th scope="col" class="num">{{ __('Total') }}</th></tr></thead>
            <tbody>
                @foreach ($summary['rows'] as $row)
                    <tr>
                        <th scope="row">@if ($row['institution'])<a href="{{ $cellUrl($row['institution']->slug) }}">{{ $row['institution']->short_name ?: $row['institution']->label() }}</a>@else{{ __('Other') }}@endif</th>
                        @foreach ($summary['years'] as $y)
                            @php $n = $row['years'][$y] ?? 0; @endphp
                            <td class="num">@if ($n && $row['institution'])<a href="{{ $cellUrl($row['institution']->slug, $y) }}">{{ num($n) }}</a>@elseif ($n){{ num($n) }}@else<span class="qx-nil" aria-label="0">·</span>@endif</td>
                        @endforeach
                        <td class="num"><b>{{ num($row['total']) }}</b></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
