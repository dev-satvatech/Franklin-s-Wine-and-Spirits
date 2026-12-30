@use('Illuminate\Support\Number')
{{-- Uploading a BottlePOS file, and every earlier one. $runs: PosImportHistory's rows, $progress: the import that waits or runs now, or null --}}
@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings', 'admin-notifications', 'admin-pos-imports'], 'js' => ['admin-pos-imports']])

@section('title', 'POS import')

@section('content')
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title">POS import</h1>
    <p class="page-head__meta">Bring prices, stock and new products in from a BottlePOS CSV file. Nothing is sent to BottlePOS.</p>
  </div>
</div>

@if ($progress)
  @include('backend.pos-imports.partials.progress', ['link' => true])
  @include('backend.partials.confirm-dialog')
@endif

<section class="card" aria-labelledby="upload-title">
  <h2 class="card__title" id="upload-title">Upload a file</h2>
  <form method="post" action="{{ route('admin.pos-imports.store') }}" enctype="multipart/form-data" class="settings-form" data-pos-upload data-max-bytes="{{ config('bottlepos.import.max_kilobytes') * 1024 }}">
    @csrf
    <label class="edit-field">
      <span>CSV file from BottlePOS</span>
      <input type="file" name="file" accept=".csv,text/csv" required aria-describedby="file-hint file-error">
      <small class="settings-hint" id="file-hint">Export all items as CSV. The order of the columns doesn’t matter. Up to {{ Number::fileSize(config('bottlepos.import.max_kilobytes') * 1024) }}.</small>
      <small class="edit-field__error" id="file-error" role="alert" data-file-error></small>
    </label>
    @include('backend.pos-imports.partials.rows', ['limit' => null])
    <div class="settings-form__actions">
      <button type="submit" class="btn btn--primary" data-busy="Uploading…">Upload and preview</button>
    </div>
    <p class="settings-hint">The preview shows what would change. Nothing is saved to the catalog before you press Import.</p>
  </form>
</section>

<section class="card card--table" aria-labelledby="history-title">
  <div class="card__head">
    <h2 class="card__title" id="history-title">Import history</h2>
  </div>
  @if ($runs->isEmpty())
    <div class="empty">
      <strong>No files yet</strong>
      <span>Every file you upload is kept here with its result.</span>
    </div>
  @else
    <div class="table-wrap">
      <table class="table table--orders table--imports">
        <thead>
          <tr>
            <th scope="col">File</th>
            <th scope="col">Uploaded</th>
            <th scope="col">Rows chosen</th>
            <th scope="col">Status</th>
            <th scope="col">Processed</th>
            <th scope="col">Imported</th>
            <th scope="col">Failed</th>
            <th scope="col">Error details</th>
            <th scope="col"><span class="sr-only">Actions</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($runs as $run)
            <tr>
              <td data-label="File" class="col-file"><a class="cell-strong" href="{{ $run['url'] }}">{{ $run['name'] }}</a></td>
              <td data-label="Uploaded"><span class="cell-stack"><span>{{ $run['date'] }}</span><small>{{ $run['time'] }}</small><small>{{ $run['by'] }}</small></span></td>
              <td data-label="Rows chosen">{{ $run['chosen'] }}</td>
              <td data-label="Status"><span class="pill pill--dot pill--{{ $run['status']->pill() }}">{{ $run['status']->label() }}</span></td>
              <td data-label="Processed" class="col-number">{{ number_format($run['processed']) }}</td>
              <td data-label="Imported" class="col-number">{{ number_format($run['imported']) }}</td>
              <td data-label="Failed" class="col-number">{{ number_format($run['failed']) }}</td>
              <td data-label="Error details" class="col-errors">@forelse ($run['errors'] as $error)<span>{{ $error }}</span>@empty — @endforelse</td>
              <td class="col-action">
                <div class="row-actions">
                  <a class="btn btn--sm btn--secondary" href="{{ $run['url'] }}">View details<span class="sr-only"> of {{ $run['name'] }}, {{ $run['date'] }} {{ $run['time'] }}</span></a>
                  @if ($run['download'])<a class="btn btn--sm btn--secondary" href="{{ $run['download'] }}">Download CSV<span class="sr-only"> {{ $run['name'] }}, {{ $run['date'] }} {{ $run['time'] }}</span></a>@endif
                </div>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
  @include('backend.partials.pager', ['orders' => $runs, 'noun' => 'file'])
</section>
@endsection
