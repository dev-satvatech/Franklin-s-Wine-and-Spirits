{{-- Upright bars, see ReportCharts::columns(). With two values the first is the lower part. The table below has the same figures. --}}
<section class="card" aria-labelledby="{{ $id }}">
  <div class="card__head">
    <div>
      <h3 class="card__title" id="{{ $id }}">{{ $chart['title'] }}</h3>
      <p class="card__sub">{{ $chart['sub'] }}</p>
    </div>
    @if (count($chart['series']) > 1)
      <div class="legend"><span><i class="is-pickup"></i>{{ $chart['series'][0] }}</span><span><i class="is-delivery"></i>{{ $chart['series'][1] }}</span></div>
    @endif
  </div>
  @if ($chart['empty'])
    <div class="empty"><strong>Nothing in this period</strong></div>
  @else
    <div class="chart" role="img" aria-label="{{ $chart['title'] }}: {{ implode('; ', array_column($chart['points'], 'title')) }}">
      <div class="chart__y" aria-hidden="true">@foreach ($chart['axis'] as $label)<span>{{ $label }}</span>@endforeach</div>
      <div class="chart__body">
        <div class="chart__plot">
          @foreach ($chart['points'] as $point)
            <div class="bar" style="--p:{{ $point['heights'][0] }}%;--d:{{ $point['heights'][1] ?? 0 }}%" title="{{ $point['title'] }}"><div class="bar__d"></div><div class="bar__p"></div></div>
          @endforeach
        </div>
        <div class="chart__x report__days" aria-hidden="true">@foreach ($chart['points'] as $point)<span>{{ $point['label'] }}</span>@endforeach</div>
      </div>
    </div>
  @endif
</section>
