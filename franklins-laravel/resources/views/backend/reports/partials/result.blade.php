{{-- Everything that follows the filters. Drawn again by admin-reports.js. --}}
<h2 class="report__period" data-list-summary>{{ $filters->period->label() }}</h2>

<section class="kpis" aria-label="Key figures">
  @foreach ($report->cards as $card)
    <article class="card kpi">
      <span class="kpi__label">{{ $card['label'] }}</span>
      <div class="kpi__row">
        <span class="kpi__value">{{ $card['value'] }}</span>
        @if ($card['delta'] !== null)
          <span class="pill pill--{{ match ($card['good']) { true => 'success', false => 'danger', null => 'neutral' } }}" title="{{ $filters->period->versus }}"><span class="sr-only">Change {{ $filters->period->versus }}: </span>{{ $card['delta'] }}</span>
        @endif
      </div>
      <span class="kpi__note">{{ $card['note'] }}</span>
    </article>
  @endforeach
</section>

<div @class(['report__charts', 'report__charts--two' => count($report->charts) > 1])>
  @foreach ($report->charts as $chart)
    @include('backend.reports.partials.chart-'.$chart['kind'], ['id' => 'chart-'.$loop->iteration])
  @endforeach
</div>

@foreach ($report->tables as $table)
  @include('backend.reports.partials.table', ['id' => 'table-'.$loop->iteration])
@endforeach
