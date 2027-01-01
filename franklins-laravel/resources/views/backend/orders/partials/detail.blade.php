{{--
  Everything on the order page. data-view parts are hidden while editing, data-edit parts are shown only then; the edit
  fields belong to the form "edit-order". Buttons marked "Coming later" are in the design but are not built yet.
--}}
@include('backend.partials.breadcrumbs', ['url' => route('admin.orders.index'), 'label' => 'Back to orders'])

<div class="detail-head">
  <div class="detail-head__text">
    <div class="detail-head__title-row">
      <h1 class="page-head__title" tabindex="-1" data-heading>Order #{{ $o['number'] }}</h1>
      <x-backend.fulfilment :delivery="$o['delivery']" />
      <x-backend.status :status="$o['status']" />
    </div>
    <p class="page-head__meta">Placed {{ $o['placedAt'] }} · from Website · Due by {{ $o['dueAt'] }}</p>
  </div>

  <div class="detail-head__actions" data-view>
    @include('backend.partials.refresh', ['label' => 'Refresh order'])
    @if ($o['edit'])
      <button type="button" class="btn btn--secondary" data-edit-start>
        <x-backend.icon name="edit" class="icon" style="width:16px;height:16px" />
        Edit order
      </button>
    @endif
    <button type="button" class="btn btn--secondary" data-print>
      <x-backend.icon name="print" class="icon" style="width:16px;height:16px" />
      Print
    </button>
    <div class="menu">
      <button type="button" class="btn btn--secondary btn--icon" data-menu-toggle aria-haspopup="true" aria-expanded="false" aria-label="More actions">
        <x-backend.icon name="more" class="icon" />
      </button>
      <div class="menu__list" role="menu" hidden>
        @can('orders.refund')
          <button type="button" role="menuitem" @if ($o['canRefund']) data-dialog-open="refund-dialog" @else disabled title="Only a paid order that is completed or cancelled can be refunded" @endif>Refund</button>
        @endcan
        <button type="button" role="menuitem" disabled title="Coming later">Resend confirmation email</button>
        @can('orders.cancel')
          <button type="button" role="menuitem" class="is-danger" @if ($o['canCancel']) data-dialog-open="cancel-dialog" @else disabled title="{{ $o['driverBooked'] ? 'Cancel the DoorDash booking first' : 'Only New, Preparing, Ready for pickup and Delivery failed orders can be cancelled' }}" @endif>Cancel order</button>
        @endcan
      </div>
    </div>
    @if ($o['canFail'])
      <button type="button" class="btn btn--secondary" data-dialog-open="delivery-failed-dialog">Delivery failed</button>
    @endif
    @if ($o['next'])
      @include('backend.orders.partials.email-customer', ['form' => 'next-step', 'status' => $o['next'], 'delivery' => $o['delivery'], 'method' => $o['deliveryMethod']])
      <button type="submit" form="next-step" class="btn btn--primary" data-next>{{ match ($o['nextAction']) { 'Accept' => 'Accept order', 'Delivered' => 'Mark delivered', 'Picked up' => 'Mark picked up', default => $o['nextAction'] } }}</button>
    @endif
  </div>
</div>

@if ($o['next'])
  <form id="next-step" hidden method="post" action="{{ route('admin.orders.advance', $o['number']) }}" data-once data-ajax="status">
    @csrf
    <input type="hidden" name="status" value="{{ $o['next']->value }}">
  </form>
@endif

@includeWhen($o['failed'], 'backend.orders.partials.failed')

@if ($o['edit'])
  <form id="edit-order" hidden action="{{ route('admin.orders.edit.update', $o['number']) }}" data-preview="{{ route('admin.orders.edit.preview', $o['number']) }}" data-search="{{ route('admin.products.search') }}" novalidate>
    @csrf
    @method('PUT')
    <input type="hidden" name="version" value="{{ $o['edit']['version'] }}">
  </form>
  <div class="edit-bar" data-edit hidden>
    <div class="edit-bar__text">
      <strong>Editing order #{{ $o['number'] }}</strong>
      <span data-edit-diff role="status">No changes yet.</span>
    </div>
    <div class="edit-bar__actions">
      <button type="button" class="btn btn--secondary" data-edit-cancel>Discard</button>
      <button type="submit" form="edit-order" class="btn btn--primary" data-edit-save>Save changes</button>
    </div>
  </div>
@endif

<section class="card progress" aria-label="Order progress">
  <ol class="steps">
    @foreach ($o['steps'] as $step)
      <li @class(['step', 'is-done' => $step['done'], 'is-current' => $step['current']]) @if ($step['current']) aria-current="step" @endif>
        <span class="step__dot"><span class="step__num">{{ $loop->iteration }}</span><x-backend.icon name="check" width="3" class="step__check" /></span>
        <span class="step__text"><span class="step__label">{{ $step['label'] }}</span><span class="step__time">{{ $step['time'] }}</span></span>
      </li>
    @endforeach
  </ol>
</section>

<div class="detail-grid">
  <div class="stack">
    @include('backend.orders.partials.items')
    @include('backend.orders.partials.'.($o['delivery'] ? 'delivery' : 'pickup'))
    @includeWhen($o['edit'], 'backend.orders.partials.edit-fulfilment')
    @include('backend.orders.partials.activity')
  </div>
  <div class="stack">
    @include('backend.orders.partials.age-check')
    @include('backend.orders.partials.customer')
    @include('backend.orders.partials.payment')
    @include('backend.orders.partials.info')
  </div>
</div>

@includeWhen($o['canFail'], 'backend.orders.partials.delivery-failed-dialog')
@can('orders.cancel')
  @includeWhen($o['canCancel'], 'backend.orders.partials.cancel-dialog')
@endcan
@can('orders.refund')
  @includeWhen($o['canRefund'], 'backend.orders.partials.refund-dialog')
@endcan
