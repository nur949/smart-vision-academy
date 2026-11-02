<section class="tl-sec">
    <h2>{{ __('aPTT adjustment (DVT and PE nomogram)') }}</h2>
    <p class="tl-source">{{ __('Check aPTT 6 hours after starting and 6 hours after every change. Many labs report a ratio to control instead of seconds.') }}</p>
    <div class="tl-table-wrap">
        <table class="tl-table">
            <thead><tr><th>{{ __('aPTT') }}</th><th>{{ __('Bolus') }}</th><th>{{ __('Infusion change') }}</th></tr></thead>
            <tbody>
                <tr class="is-warn"><td>{{ __('Under 35 s (under 1.2 × control)') }}</td><td>{{ __('80 units/kg') }}</td><td>{{ __('Increase by 4 units/kg/hr') }}</td></tr>
                <tr class="is-warn"><td>{{ __('35 to 45 s (1.2 to 1.5 ×)') }}</td><td>{{ __('40 units/kg') }}</td><td>{{ __('Increase by 2 units/kg/hr') }}</td></tr>
                <tr class="is-ok"><td>{{ __('46 to 70 s (1.5 to 2.3 ×)') }}</td><td>{{ __('None') }}</td><td>{{ __('No change') }}</td></tr>
                <tr class="is-warn"><td>{{ __('71 to 90 s (2.3 to 3 ×)') }}</td><td>{{ __('None') }}</td><td>{{ __('Decrease by 2 units/kg/hr') }}</td></tr>
                <tr class="is-bad"><td>{{ __('Over 90 s (over 3 ×)') }}</td><td>{{ __('None') }}</td><td>{{ __('Stop for 1 hour, then decrease by 3 units/kg/hr') }}</td></tr>
            </tbody>
        </table>
    </div>
</section>
