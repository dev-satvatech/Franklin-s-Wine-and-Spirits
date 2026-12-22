<section class="card id-card" aria-labelledby="id-title">
  <div class="id-card__head">
    <x-backend.icon name="shield" />
    <h2 class="card__title" id="id-title">Age verification</h2>
  </div>
  <p class="id-card__text">Check a valid 21+ photo ID {{ $o['delivery'] ? 'at the door' : 'at pickup' }} before handing over the order.</p>
  <label class="id-card__check" title="Coming later">
    <input type="checkbox" disabled>
    Valid 21+ ID checked
  </label>
</section>
