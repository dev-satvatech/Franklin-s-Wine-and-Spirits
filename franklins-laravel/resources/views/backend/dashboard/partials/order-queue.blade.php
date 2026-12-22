<section class="card" aria-labelledby="queue-title">
  <div class="card__head">
    <h2 class="card__title" id="queue-title">Order queue</h2>
    <a href="{{ route('admin.orders.index', ['status' => 'new']) }}" class="card__link">Open queue</a>
  </div>
  <div class="queue">
    @foreach (['new' => ['New — needs accepting', '--accent'], 'preparing' => ['Preparing', '--warning-dot'], 'ready' => ['Ready for pickup', '--success-dot'], 'out_for_delivery' => ['Out for delivery', '--violet-dot']] as $tab => [$label, $colour])
      <a href="{{ route('admin.orders.index', ['status' => $tab]) }}" @class(['queue__item', 'is-primary' => $tab === 'new'])>
        <span class="queue__dot" style="background:var({{ $colour }})"></span>
        <span class="queue__label">{{ $label }}</span>
        <span class="queue__count">{{ $queue->count($tab) }}</span>
      </a>
    @endforeach
  </div>
  <div class="callout">
    <x-backend.icon name="id-card" class="icon" />
    <span>Check a valid 21+ ID at pickup and at the door for every order.</span>
  </div>
</section>
