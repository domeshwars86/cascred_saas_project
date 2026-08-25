{{--
    Small "+12.5%" / "-4.0%" indicator next to a KPI figure, comparing it
    to a real prior period (see DashboardController::percentChange()).
    Renders nothing when $value is null - that means there was no prior
    period to compare against (e.g. zero collected yesterday), and
    showing a fabricated "+100%" or a bare 0% would misrepresent that as
    a meaningful trend rather than a missing baseline.
--}}
@props(['value'])

@if (! is_null($value))
    @php
        $isUp = $value >= 0;
    @endphp
    <span class="cc-trend {{ $isUp ? 'cc-trend-up' : 'cc-trend-down' }}">
        <i class="bi {{ $isUp ? 'bi-arrow-up-short' : 'bi-arrow-down-short' }}"></i>{{ number_format(abs($value), 1) }}%
    </span>
@endif
