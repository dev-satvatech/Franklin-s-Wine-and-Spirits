@use('App\Enums\ReportType')
{{-- The reports this person may open. Drawn again when the period changes, because the tabs keep it. --}}
<nav class="tabs" aria-label="Reports">
  @foreach (ReportType::cases() as $tab)
    @can($tab->permission())
      <a href="{{ route('admin.reports.show', ['report' => $tab] + $filters->tabQuery($tab)) }}" class="tab" @if ($tab === $type) aria-current="page" @endif>{{ $tab->label() }}</a>
    @endcan
  @endforeach
</nav>
