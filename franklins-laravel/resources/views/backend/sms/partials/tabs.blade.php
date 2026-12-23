<nav class="tabs" aria-label="SMS notifications">
  <a class="tab" href="{{ route('admin.sms.index') }}" @if (request()->routeIs('admin.sms.index')) aria-current="page" @endif>Subscribers and sending</a>
  <a class="tab" href="{{ route('admin.sms.history') }}" @if (request()->routeIs('admin.sms.history')) aria-current="page" @endif>Sending history</a>
</nav>
