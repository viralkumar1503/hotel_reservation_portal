@php
  $canBookings = auth()->user()->can('bookings.view');
  $canEnquiries = auth()->user()->can('enquiries.view');
  $allDates = ['date_from' => '', 'date_to' => ''];
  $outcomeLinks = [
    'confirmed' => $canBookings ? route('group-bookings.index', $allDates) : null,
    'open' => $canEnquiries ? route('enquiries.index', ['enquiry_from' => '', 'enquiry_to' => '']) : null,
    'lost' => $canEnquiries ? route('cancelled-inquiries.index', $allDates) : null,
    'cancelled' => $canBookings ? route('cancelled-bookings.index', $allDates) : null,
  ];
@endphp

<div class="dash-charts">
  @if ($revenueChart)
    <section class="card dash-chart" aria-labelledby="revenueChartTitle">
      <div class="dash-chart-head">
        <div>
          <h2 id="revenueChartTitle">Booked revenue by arrival month</h2>
          <p>Confirmed groups, {{ $revenueChart['months'][0]['name'] }} to {{ end($revenueChart['months'])['name'] }}</p>
        </div>
        <div class="dash-chart-total">
          <strong>£{{ number_format($revenueChart['total'], 0) }}</strong>
          <span>{{ number_format($revenueChart['bookings']) }} {{ Str::plural('booking', $revenueChart['bookings']) }}</span>
        </div>
      </div>

      @if ($revenueChart['highest'] > 0)
        <div class="col-chart">
          <div class="col-chart-grid" aria-hidden="true">
            @foreach ($revenueChart['ticks'] as $tick)
              <div style="bottom: {{ round($tick['value'] / $revenueChart['max'] * 100, 3) }}%"><span>{{ $tick['label'] }}</span></div>
            @endforeach
          </div>
          <div class="col-chart-plot">
            @foreach ($revenueChart['months'] as $month)
              @php
                $height = round(max(0, $month['revenue']) / $revenueChart['max'] * 100, 3);
                $summary = $month['bookings'].' '.Str::plural('booking', $month['bookings']);
              @endphp
              <{{ $canBookings ? 'a' : 'div' }}
                @if ($canBookings) href="{{ route('group-bookings.index', ['date_month' => $month['key']]) }}" @else role="img" tabindex="0" @endif
                class="col-chart-col{{ $month['current'] ? ' is-current' : '' }}"
                aria-label="{{ $month['name'] }}: £{{ number_format($month['revenue'], 2) }}, {{ $summary }}">
                <span class="col-chart-track">
                  @if ($height > 0)<span class="col-chart-bar" style="height: {{ $height }}%"></span>@endif
                  <span class="col-chart-tip" style="bottom: calc({{ $height }}% + 8px)">
                    <strong>£{{ number_format($month['revenue'], 2) }}</strong>
                    <span>{{ $month['name'] }}, {{ $summary }}</span>
                  </span>
                </span>
                <span class="col-chart-label"><b>{{ $month['short'][0] }}<span>{{ substr($month['short'], 1) }}</span></b><small>{{ $month['year'] }}</small></span>
              </{{ $canBookings ? 'a' : 'div' }}>
            @endforeach
          </div>
        </div>
      @else
        <p class="dash-chart-empty">No confirmed revenue in these months yet. Confirmed groups will appear here by arrival date.</p>
      @endif
    </section>
  @endif

  <section class="card dash-chart" aria-labelledby="outcomeChartTitle">
    <div class="dash-chart-head">
      <div>
        <h2 id="outcomeChartTitle">Enquiry outcomes</h2>
        <p>Where every enquiry stands now</p>
      </div>
    </div>

    @if ($outcomeChart['total'] > 0)
      <div class="donut">
        <div class="donut-ring">
          <svg viewBox="0 0 120 120" aria-hidden="true" focusable="false">
            @foreach ($outcomeChart['parts'] as $part)
              @if ($part['count'] > 0)
                {{-- pathLength makes the ring 100 units long; 0.7 is the gap between parts --}}
                <circle class="donut-part is-{{ $part['key'] }}" cx="60" cy="60" r="50" pathLength="100"
                  stroke-dasharray="{{ $part['percent'] >= 100 ? '100 0' : round(max(0.4, $part['percent'] - 0.7), 3).' 100' }}"
                  stroke-dashoffset="{{ round(-$part['offset'], 3) }}"/>
              @endif
            @endforeach
          </svg>
          <div class="donut-total"><strong>{{ number_format($outcomeChart['total']) }}</strong><span>{{ Str::plural('enquiry', $outcomeChart['total']) }}</span></div>
        </div>
        <ul class="donut-legend">
          @foreach ($outcomeChart['parts'] as $part)
            <li class="is-{{ $part['key'] }}">
              <{{ $outcomeLinks[$part['key']] ? 'a' : 'div' }} @if ($outcomeLinks[$part['key']]) href="{{ $outcomeLinks[$part['key']] }}" @endif>
                <i class="donut-key" aria-hidden="true"></i>
                <span>{{ $part['label'] }}</span>
                <strong>{{ number_format($part['count']) }}</strong>
                <em>{{ number_format($part['percent'], 0) }}%</em>
              </{{ $outcomeLinks[$part['key']] ? 'a' : 'div' }}>
            </li>
          @endforeach
        </ul>
      </div>
    @else
      <p class="dash-chart-empty">No enquiries yet. New enquiries will appear here as they come in.</p>
    @endif
  </section>
</div>
