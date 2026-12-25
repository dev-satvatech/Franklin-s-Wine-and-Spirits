@use('App\Services\Admin\Reports\ReportFilters')
@use('App\Services\Admin\Reports\ReportPeriod')
{{-- One page for every report. $type: ReportType, $report: Report, $choices: the departments and brands of the Products report. --}}
@extends('backend.layouts.app', ['css' => ['admin-reports'], 'js' => ['admin-list', 'admin-reports']])

@section('title', $type->label().' report')

@section('content')
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title">{{ $type->label() }} report</h1>
    <p class="page-head__meta">{{ $type->description() }}</p>
  </div>
  <div class="page-head__actions">
    @include('backend.partials.refresh', ['label' => 'Refresh report'])
    @can('export-reports')
      <a class="btn btn--secondary" href="{{ route('admin.reports.export', ['report' => $type] + $filters->query()) }}" data-export title="The main table of this report, with every row">
        <x-backend.icon name="download" class="icon" style="width:16px;height:16px" />
        Export CSV
      </a>
    @endcan
  </div>
</div>

<div data-report-tabs>
  @include('backend.reports.partials.tabs')
</div>

{{-- A plain GET form. admin-reports.js applies it without reloading: when a choice changes, or on Apply. --}}
<form class="filters report-filters" method="get" autocomplete="off" action="{{ route('admin.reports.show', $type) }}" aria-label="Report filters" data-report-filters>
  <input type="hidden" name="sort" value="{{ $filters->sort }}">
  <input type="hidden" name="dir" value="{{ $filters->ascending ? 'asc' : '' }}">
  @foreach (array_filter([
      ['period', 'Period', ReportPeriod::CHOICES, $filters->period->choice],
      $type->filtersByFulfilment() ? ['type', 'Fulfilment', ReportFilters::TYPES, $filters->type] : null,
      $choices ? ['group', 'Group by', ReportFilters::GROUPS, $filters->group] : null,
      $choices ? ['department', 'Department', $choices['department'], $filters->department] : null,
      $choices ? ['brand', 'Brand', $choices['brand'], $filters->brand] : null,
  ]) as [$name, $label, $options, $chosen])
    <label class="select">
      <span class="sr-only">{{ $label }}</span>
      <select name="{{ $name }}">
        @foreach ($options as $value => $text)
          <option value="{{ $value }}" @selected((string) $value === (string) ($chosen ?: ''))>{{ $text }}</option>
        @endforeach
      </select>
    </label>
  @endforeach
  <div class="filters__dates" data-custom-dates @if ($filters->period->choice !== 'custom') hidden @endif>
    <label for="date-from">From</label>
    <input id="date-from" name="from" type="date" value="{{ $filters->period->from }}">
    <label for="date-to">to</label>
    <input id="date-to" name="to" type="date" value="{{ $filters->period->to }}">
    <button type="submit" class="btn btn--secondary">Apply</button>
  </div>
  <noscript><button type="submit" class="btn btn--secondary">Apply</button></noscript>
</form>

<div class="report" data-report>
  @include('backend.reports.partials.result')
</div>
@endsection
