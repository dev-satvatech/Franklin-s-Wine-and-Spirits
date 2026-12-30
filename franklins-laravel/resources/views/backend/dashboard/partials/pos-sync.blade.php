{{-- The last import of a BottlePOS CSV file. An automatic sync is not built yet. --}}
<section class="card" aria-labelledby="sync-title">
  <div class="card__head">
    <h2 class="card__title" id="sync-title">POS sync</h2>
    <span class="pill pill--dot pill--{{ $sync['pill'] }}">{{ $sync['state'] }}</span>
  </div>
  <dl class="stats" style="margin:0">
    <div class="stat"><dt>Last import</dt><dd>{{ $sync['last'] }}</dd></div>
    <div class="stat"><dt>Source</dt><dd>BottlePOS</dd></div>
    <div class="stat"><dt>Products live</dt><dd>{{ number_format($sync['live']) }}</dd></div>
    <div class="stat"><dt>Items updated</dt><dd>{{ $sync['updated'] }}</dd></div>
  </dl>
  @can('products.import')
    <a class="btn btn--secondary btn--block" href="{{ route('admin.pos-imports.index') }}">
      <x-backend.icon name="refresh" class="icon" style="width:16px;height:16px" />
      Import a CSV file
    </a>
  @endcan
</section>
