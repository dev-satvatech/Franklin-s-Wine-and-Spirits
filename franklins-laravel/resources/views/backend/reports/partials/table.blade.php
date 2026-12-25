{{-- $table: ReportTable. Headings of columns that can be sorted are links. --}}
<section class="card card--table" aria-labelledby="{{ $id }}">
  <div class="card__head"><h3 class="card__title" id="{{ $id }}">{{ $table->title }}</h3></div>
  @if ($table->isEmpty())
    <div class="empty"><strong>Nothing to show</strong><span>{{ $table->empty }}</span></div>
  @else
    <div class="table-wrap" tabindex="0" role="region" aria-labelledby="{{ $id }}">
      <table class="table table--report">
        <thead>
          <tr>
            @foreach ($table->columns as $key => $column)
              @php($sorted = $table->sort === $key)
              <th scope="col" @class(['is-number' => $column['type'] !== 'text']) @if ($sorted) aria-sort="{{ $table->ascending ? 'ascending' : 'descending' }}" @endif>
                @if ($column['sort'] ?? false)
                  {{-- A name starts at A, a figure at the highest. --}}
                  @php($ascending = $sorted ? ! $table->ascending : $column['type'] === 'text')
                  <a href="{{ route('admin.reports.show', ['report' => $filters->report] + $filters->query(['sort' => $key, 'dir' => $ascending ? 'asc' : ''])) }}">{{ $column['label'] }}<span class="sort-mark" aria-hidden="true">{{ $sorted ? ($table->ascending ? '↑' : '↓') : '' }}</span></a>
                @else
                  {{ $column['label'] }}
                @endif
              </th>
            @endforeach
          </tr>
        </thead>
        <tbody>
          @foreach ($table->rows as $row)
            <tr>
              @foreach ($table->columns as $key => $column)
                @php($text = $table->text($key, $row[$key]))
                <{{ $loop->first ? 'th scope=row' : 'td' }} @class(['is-number' => $column['type'] !== 'text', 'is-zero' => $row[$key] === 0])>@isset($row['urls'][$key])<a href="{{ $row['urls'][$key] }}">{{ $text }}</a>@else{{ $text }}@endisset</{{ $loop->first ? 'th' : 'td' }}>
              @endforeach
            </tr>
          @endforeach
        </tbody>
        @if ($table->totals !== null)
          <tfoot>
            <tr>
              @foreach ($table->columns as $key => $column)
                @if ($loop->first)
                  <th scope="row">Total</th>
                @else
                  <td @class(['is-number' => $column['type'] !== 'text'])>{{ isset($table->totals[$key]) ? $table->text($key, $table->totals[$key]) : '' }}</td>
                @endif
              @endforeach
            </tr>
          </tfoot>
        @endif
      </table>
    </div>
    @if ($table->pages()?->hasPages())
      @include('backend.partials.pager', ['orders' => $table->pages(), 'noun' => 'row'])
    @endif
  @endif
  @if ($table->note !== '')<p class="footnote report__note">{{ $table->note }}</p>@endif
</section>
