{{-- Rows to check. $id, $title, $intro, $issues: PosImportHistory::issues() or planned() --}}
@if ($issues['total'] > 0)
  <section class="card card--table" id="{{ $id }}" aria-labelledby="{{ $id }}-title">
    <div class="card__head">
      <div>
        <h2 class="card__title" id="{{ $id }}-title">{{ $title }} ({{ number_format($issues['total']) }})</h2>
        <p class="settings-hint">{{ $intro }}</p>
      </div>
    </div>
    <div class="table-wrap">
      <table class="table table--orders table--import-rows">
        <thead>
          <tr>
            <th scope="col">Row</th>
            <th scope="col">Stock code</th>
            <th scope="col">Name</th>
            <th scope="col">Reason</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($issues['rows'] as $issue)
            <tr>
              <td data-label="Row">{{ $issue['row'] }}</td>
              <td data-label="Stock code" class="col-code">{{ $issue['code'] ?? '—' }}</td>
              <td data-label="Name" class="col-name"><span class="cell-strong">{{ $issue['name'] ?: '—' }}</span></td>
              <td data-label="Reason" class="col-reason">{{ $issue['reason'] }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @if ($issues['pages'])
      @include('backend.partials.pager', ['orders' => $issues['pages'], 'noun' => 'message'])
    @elseif ($issues['total'] > $issues['rows']->count())
      <p class="pos-cut">The first {{ number_format($issues['rows']->count()) }} are shown. After the import, its details list all of them.</p>
    @endif
  </section>
@endif
