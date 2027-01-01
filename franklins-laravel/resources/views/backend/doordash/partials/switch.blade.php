@use('App\Enums\DoorDashEnvironment')
{{-- The tabs, and which environment shows. $tab, $filters: see index.blade.php --}}
@php
  $isLogs = $tab === 'logs';
  $environment = $filters->environment;
  $address = $isLogs ? 'admin.doordash.logs' : 'admin.doordash.index';
@endphp
<nav class="tabs" aria-label="DoorDash">
  <a class="tab" href="{{ route('admin.doordash.index', ['environment' => $environment]) }}" @unless ($isLogs) aria-current="page" @endunless>Deliveries</a>
  @can('doordash.logs')
    <a class="tab" href="{{ route('admin.doordash.logs', ['environment' => $environment]) }}" @if ($isLogs) aria-current="page" @endif>Logs</a>
  @endcan
</nav>

{{-- Plain links to a different set, with its filters empty. admin-list.js opens them without reloading. --}}
<nav class="doordash-switch" aria-label="Environment" data-list-switch>
  @foreach ([DoorDashEnvironment::Production, DoorDashEnvironment::Sandbox] as $each)
    <a href="{{ route($address, ['environment' => $each]) }}" @if ($each === $environment) aria-current="true" @endif>{{ $each->label() }}</a>
  @endforeach
</nav>
@if ($environment === DoorDashEnvironment::Sandbox)
  <p class="doordash-sandbox" role="note"><span class="pill pill--warning">Sandbox</span> These are tests. No driver came and nothing was charged.</p>
@endif
