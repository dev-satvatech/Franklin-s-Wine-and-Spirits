{{-- Title, status and the status buttons. Drawn again after a status change. --}}
<div class="detail-head">
  <div class="detail-head__text">
    <div class="detail-head__title-row">
      <h1 class="page-head__title" tabindex="-1" data-heading>{{ $i['title'] }}</h1>
      <span class="status status--{{ $i['status']->css() }}">{{ $i['status']->label() }}</span>
    </div>
    <p class="page-head__meta">{{ $i['name'] }} · Sent {{ $i['sentAt'] }}</p>
  </div>
  <div class="detail-head__actions">
    @include('backend.partials.refresh', ['label' => 'Refresh this page'])
    @can($i['module'].'.delete')
      <button type="button" class="btn btn--danger-outline" data-dialog-open="delete-dialog"><x-backend.icon name="trash" class="icon" style="width:16px;height:16px" />Delete</button>
    @endcan
  </div>
</div>

@can($i['module'].'.manage')
<form method="post" action="{{ $i['routes']['status'] }}" class="card inquiry-status" data-ajax="status" aria-label="Change the status">
  @csrf
  <span class="inquiry-status__label" aria-hidden="true">Set status</span>
  @foreach ($i['statuses'] as $status)
    @if ($status === $i['status'])
      <button type="button" class="btn btn--sm btn--secondary is-current" aria-current="true" disabled><x-backend.icon name="check" class="icon" style="width:14px;height:14px" />{{ $status->label() }}</button>
    @elseif ($i['claim'] && $status->needsReason())
      {{-- These two need a reason, so they lead to its field. --}}
      <a class="btn btn--sm btn--secondary" href="#outcome" data-outcome="{{ $status->value }}">{{ $status->action() }}</a>
    @else
      <button type="submit" class="btn btn--sm btn--secondary" name="status" value="{{ $status->value }}">{{ $status->action() }}</button>
    @endif
  @endforeach
</form>
@endcan
