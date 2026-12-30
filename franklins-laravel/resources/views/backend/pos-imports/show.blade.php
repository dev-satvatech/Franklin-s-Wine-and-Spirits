@use('App\Enums\SyncRunStatus')
{{-- One uploaded file. $run, $row: PosImportHistory::row(), $preview: ImportPreview::for() before the import, or null, $problem: why there is none, $last: the full import that had far more rows, or null, $failures, $warnings --}}
@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings', 'admin-notifications', 'admin-pos-imports'], 'js' => ['admin-pos-imports']])
@php($running = $row['status'] === SyncRunStatus::Running)
@php($waits = $row['status'] === SyncRunStatus::Uploaded)

@section('title', $waits ? 'Import preview' : 'Import details')

@section('content')
@include('backend.partials.breadcrumbs', ['url' => route('admin.pos-imports.index'), 'label' => 'Back to POS import'])
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title pos-title">{{ $row['name'] }} <span class="pill pill--dot pill--{{ $row['status']->pill() }}" data-run-status>{{ $row['status']->label() }}</span></h1>
    <p class="page-head__meta">Uploaded {{ $row['date'] }}, {{ $row['time'] }} by {{ $row['by'] }} @if ($run->sync_run_file_rows > 0)· {{ $run->isFull() ? 'All '.number_format($run->sync_run_file_rows).' rows' : $row['chosen'].' of '.number_format($run->sync_run_file_rows).' rows' }}@endif</p>
  </div>
  <div class="page-head__actions">
    @if ($row['download'])<a class="btn btn--secondary" href="{{ $row['download'] }}"><x-backend.icon name="download" class="icon" style="width:16px;height:16px" /> Download CSV</a>@endif
  </div>
</div>

@if ($problem ?? $run->sync_run_error_message)
  <p class="flash flash--error" role="alert">{{ $problem ?? $run->sync_run_error_message }}</p>
@endif

@if ($preview)
  <section class="card" aria-labelledby="preview-title" data-before-import>
    <h2 class="card__title" id="preview-title">Preview: nothing is saved yet</h2>
    <dl class="pos-counts">
      @foreach ([
          'Rows' => $preview['rows'], 'Will be imported' => $preview['imported'], 'Will fail' => $preview['failed'],
          'New products (drafts)' => $preview['products'], 'Linked to a product by UPC' => $preview['linked'],
          'New POS items' => $preview['created'], 'Changed POS items' => $preview['updated'], 'Unchanged POS items' => $preview['unchanged'],
          'New departments' => count($preview['departments']),
      ] as $label => $count)
        <div><dt>{{ $label }}</dt><dd>{{ number_format($count) }}</dd></div>
      @endforeach
    </dl>
    @if ($preview['departments'] !== [])
      <p class="settings-hint">New departments, inactive until you switch them on: {{ implode(', ', $preview['departments']) }}.</p>
    @endif
    @if ($preview['deactivated'] > 0)
      <p class="notice notice--warning"><span class="notice__text">{{ number_format($preview['deactivated']) }} {{ Str::plural('POS item', $preview['deactivated']) }} will become inactive, because {{ $preview['deactivated'] === 1 ? 'it is' : 'they are' }} missing from this file and the last full one.</span></p>
    @endif
  </section>
@endif

@if ($running || $preview)
  <section class="card" aria-label="Import" data-pos-import>
    <div class="pos-progress" data-progress-box tabindex="-1" @unless ($running) hidden @endunless>
      <strong data-progress-title role="status">{{ $running ? 'Not finished' : '' }}</strong>
      <progress max="{{ $run->rows() }}" value="{{ $row['processed'] }}" aria-label="Rows done"></progress>
      <dl class="pos-counts">
        @foreach (['total' => ['Rows', $run->rows()], 'processed' => ['Processed', $row['processed']], 'imported' => ['Imported', $row['imported']], 'failed' => ['Failed', $row['failed']]] as $key => [$label, $count])
          <div><dt>{{ $label }}</dt><dd data-progress="{{ $key }}">{{ number_format($count) }}</dd></div>
        @endforeach
      </dl>
    </div>
    <form method="post" action="{{ route('admin.pos-imports.import', $run) }}" data-import-form>
      @csrf
      @if ($last)
        <div class="notice notice--warning">
          <label class="pos-check"><input type="checkbox" name="complete" value="1" required>
            <span>This file has {{ number_format($run->sync_run_file_rows) }} rows and the last full import had {{ number_format($last->sync_run_file_rows) }}. I checked that the file is complete.</span></label>
        </div>
      @endif
      <div class="settings-form__actions pos-actions">
        @if ($running)<button type="submit" class="btn btn--secondary" form="stop-import">Stop</button>@endif
        <button type="submit" class="btn btn--primary">{{ $running ? 'Continue the import' : 'Import '.number_format($run->rows()).' '.Str::plural('row', $run->rows()) }}</button>
      </div>
    </form>
    @if ($running)
      <form method="post" action="{{ route('admin.pos-imports.stop', $run) }}" id="stop-import" class="pos-stop">@csrf</form>
      <p class="settings-hint" data-interrupted>Continue goes on after the last saved row. Stop ends the import and keeps the rows that were saved.</p>
    @endif
  </section>
@endif

@if (! $running && ! $waits && $run->sync_run_file_rows > 0)
  <section class="card" aria-labelledby="result-title">
    <h2 class="card__title" id="result-title">Result</h2>
    <dl class="pos-counts">
      @foreach ([
          'Total processed' => $row['processed'], 'Successfully imported' => $row['imported'], 'Failed' => $row['failed'],
          'Products added' => $run->sync_run_products_count, 'POS items added' => $run->sync_run_created_count, 'POS items changed' => $run->sync_run_updated_count,
          'Departments added' => $run->sync_run_departments_count, 'Made inactive (missing)' => $run->sync_run_deactivated_count,
      ] as $label => $count)
        <div><dt>{{ $label }}</dt><dd>{{ number_format($count) }}</dd></div>
      @endforeach
    </dl>
    @if ($run->sync_run_products_count > 0)
      <p class="settings-hint">New products are drafts. Publish them on the @can('products.view')<a href="{{ route('admin.products.index', ['status' => 'draft']) }}">Products page</a>@else Products page @endcan when they are ready.</p>
    @endif
  </section>
@endif

@include('backend.pos-imports.partials.issues', ['id' => 'failed-rows', 'title' => $preview ? 'Rows that will fail' : 'Failed rows', 'issues' => $failures,
    'intro' => 'Held back or not saved. Correct them in BottlePOS and import a new file.'])
@include('backend.pos-imports.partials.issues', ['id' => 'warnings', 'title' => 'Warnings', 'issues' => $warnings,
    'intro' => $preview ? 'These rows will be imported, but are worth a look.' : 'These rows were imported, but are worth a look.'])

@if (! $running && $run->sync_run_file_rows > 0)
  <section class="card" aria-labelledby="again-title" data-before-import>
    <h2 class="card__title" id="again-title">{{ $waits ? 'Choose other rows' : 'Import this file again' }}</h2>
    @unless ($waits)<p class="settings-hint">Rows that were imported before are updated, never added twice.</p>@endunless
    <form method="post" action="{{ route('admin.pos-imports.rows', $run) }}" class="settings-form">
      @csrf
      @include('backend.pos-imports.partials.rows', ['limit' => $run->sync_run_row_limit])
      <div class="settings-form__actions"><button type="submit" class="btn btn--secondary">Preview</button></div>
    </form>
  </section>
@endif
@endsection
