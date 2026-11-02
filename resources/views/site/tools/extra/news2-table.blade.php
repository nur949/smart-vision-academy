<section class="tl-sec">
    <h2>{{ __('Clinical response to the score') }}</h2>
    <div class="tl-table-wrap">
        <table class="tl-table">
            <thead><tr><th>{{ __('NEWS2') }}</th><th>{{ __('Monitoring') }}</th><th>{{ __('Response') }}</th></tr></thead>
            <tbody>
                <tr><td>{{ num(0) }}</td><td>{{ __('At least every 12 hours') }}</td><td>{{ __('Continue routine observations') }}</td></tr>
                <tr><td>{{ num(1) }}-{{ num(4) }}</td><td>{{ __('At least every 4 to 6 hours') }}</td><td>{{ __('Registered nurse assesses and decides if care needs to change') }}</td></tr>
                <tr class="is-warn"><td>{{ __('3 in one parameter') }}</td><td>{{ __('At least every hour') }}</td><td>{{ __('Inform the doctor for an urgent ward review') }}</td></tr>
                <tr class="is-warn"><td>{{ num(5) }}-{{ num(6) }}</td><td>{{ __('At least every hour') }}</td><td>{{ __('Urgent review by a doctor skilled in acute illness') }}</td></tr>
                <tr class="is-bad"><td>{{ num(7) }}+</td><td>{{ __('Continuous monitoring') }}</td><td>{{ __('Emergency response team, consider moving to HDU or ICU') }}</td></tr>
            </tbody>
        </table>
    </div>
</section>
