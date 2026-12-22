{{-- "Sync now" stays off until the BottlePOS connection is built. --}}
<section class="card" aria-labelledby="sync-title">
  <div class="card__head">
    <h2 class="card__title" id="sync-title">POS sync</h2>
    <span class="pill pill--dot pill--{{ $sync['pill'] }}">{{ $sync['state'] }}</span>
  </div>
  <dl class="stats" style="margin:0">
    <div class="stat"><dt>Last sync</dt><dd>{{ $sync['last'] }}</dd></div>
    <div class="stat"><dt>Source</dt><dd>BottlePOS</dd></div>
    <div class="stat"><dt>Products live</dt><dd>{{ number_format($sync['live']) }}</dd></div>
    <div class="stat"><dt>Items updated</dt><dd>{{ $sync['updated'] }}</dd></div>
  </dl>
  <button type="button" class="btn btn--secondary btn--block" disabled title="Available once BottlePOS is connected">
    <x-backend.icon name="refresh" class="icon" style="width:16px;height:16px" />
    Sync now
  </button>
</section>
