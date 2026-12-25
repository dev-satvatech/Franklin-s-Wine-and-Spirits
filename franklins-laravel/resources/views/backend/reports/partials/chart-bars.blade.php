{{-- Lying bars with names, see ReportCharts::bars(). --}}
<section class="card" aria-labelledby="{{ $id }}">
  <div>
    <h3 class="card__title" id="{{ $id }}">{{ $chart['title'] }}</h3>
    <p class="card__sub">{{ $chart['sub'] }}</p>
  </div>
  @if ($chart['empty'])
    <div class="empty"><strong>Nothing in this period</strong></div>
  @else
    <ol class="ranking" role="list">
      @foreach ($chart['rows'] as $row)
        <li>
          <span class="ranking__name">{{ $row['label'] }}</span>
          <span class="ranking__value">{{ $row['value'] }}</span>
          <span class="ranking__bar" style="--w:{{ $row['width'] }}%" aria-hidden="true"></span>
        </li>
      @endforeach
    </ol>
  @endif
</section>
