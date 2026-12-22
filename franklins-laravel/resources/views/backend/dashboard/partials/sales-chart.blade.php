<section class="card" aria-labelledby="sales-title">
  <div class="card__head" style="align-items:flex-start">
    <div>
      <h2 class="card__title" id="sales-title">Online sales</h2>
      <p class="card__sub">Last {{ count($chart['days']) }} days · pickup and delivery</p>
    </div>
    <div class="legend">
      <span><i class="is-pickup"></i>Pickup</span>
      <span><i class="is-delivery"></i>Delivery</span>
    </div>
  </div>

  {{-- Bars: --p / --d = the day's pickup / delivery sales as a % of the top of the axis --}}
  <div class="chart" role="img" aria-label="Daily online sales: {{ implode('; ', array_column($chart['days'], 'title')) }}">
    <div class="chart__y" aria-hidden="true">@foreach ($chart['axis'] as $label)<span>{{ $label }}</span>@endforeach</div>
    <div class="chart__body">
      <div class="chart__plot">
        @foreach ($chart['days'] as $day)
          <div class="bar" style="--p:{{ $day['pickup'] }}%;--d:{{ $day['delivery'] }}%" title="{{ $day['title'] }}"><div class="bar__d"></div><div class="bar__p"></div></div>
        @endforeach
      </div>
      <div class="chart__x" aria-hidden="true">
        @foreach ($chart['days'] as $day)<span>{{ $day['day'] }}</span>@endforeach
      </div>
    </div>
  </div>
</section>
