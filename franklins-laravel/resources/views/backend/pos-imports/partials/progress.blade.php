{{-- An import in the background. admin-pos-imports.js keeps it up to date; nothing here can start or stop it, except Cancel. $progress: PosImportHistory::progress(), $link: whether to link to its page --}}
<section class="card" aria-labelledby="progress-title" data-pos-progress @if ($progress['active']) data-status-url="{{ route('admin.pos-imports.status', $progress['id']) }}" @endif>
  <div class="card__head">
    <h2 class="card__title" id="progress-title">Import status</h2>
    <span class="pill pill--dot pill--{{ $progress['pill'] }}" role="status" data-progress-status>{{ $progress['status'] }}</span>
  </div>
  <div class="pos-progress">
    <div class="pos-progress__line"><span>{{ $progress['name'] }}</span> <strong><span data-progress="percent">{{ $progress['percent'] }}</span>%</strong></div>
    <progress max="100" value="{{ $progress['percent'] }}" aria-label="Rows done"></progress>
    <p class="settings-hint" data-progress-note @if ($progress['note'] === '') hidden @endif>{{ $progress['note'] }}</p>
    <dl class="pos-counts">
      @foreach (['total' => 'Total records', 'processed' => 'Processed records', 'imported' => 'Successful records', 'failed' => 'Failed records'] as $key => $label)
        <div><dt>{{ $label }}</dt><dd data-progress="{{ $key }}">{{ number_format($progress[$key]) }}</dd></div>
      @endforeach
      <div class="pos-time"><dt>Started</dt><dd data-progress="started">{{ $progress['started'] }}</dd></div>
      <div class="pos-time"><dt>{{ in_array($progress['status'], ['Failed', 'Cancelled'], true) ? 'Ended' : 'Completed' }}</dt><dd data-progress="finished">{{ $progress['finished'] }}</dd></div>
    </dl>
  </div>
  @if ($progress['active'])
    <div class="pos-actions">
      @if ($link)<a class="btn btn--secondary" href="{{ route('admin.pos-imports.show', $progress['id']) }}">View details</a>@endif
      <form method="post" action="{{ route('admin.pos-imports.cancel', $progress['id']) }}" data-confirm-form data-confirm="Cancel this import?" data-confirm-note="Rows that were already saved are kept. You can import the file again later." data-confirm-button="Cancel import">
        @csrf
        <button type="submit" class="btn btn--danger-outline">Cancel import</button>
      </form>
    </div>
  @endif
</section>
