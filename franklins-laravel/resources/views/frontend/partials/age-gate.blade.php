{{--
    "Are you 21 years or older?" on every customer page, before anything else on it can be used. age-gate.js opens it and
    remembers the answer. The script is not deferred: it must run before the browser draws the page below.
--}}
@php($gateLogo = $siteImages->logo())
<dialog class="age-gate" aria-labelledby="age-gate-title" aria-describedby="age-gate-text" data-age-gate data-days="{{ config('store.age_check_days') }}">
  <img class="age-gate__logo" src="{{ $gateLogo['url'] }}" alt="{{ $store['name'] }}" width="{{ $gateLogo['width'] }}" height="{{ $gateLogo['height'] }}">
  <div data-age-question>
    <h2 class="age-gate__title" id="age-gate-title" tabindex="-1" autofocus>Are you 21 years or older?</h2>
    <p class="age-gate__text" id="age-gate-text">We only provide services to adults of legal drinking age.</p>
    <div class="age-gate__actions">
      <button class="btn btn--primary btn--block" type="button" data-age-yes>Yes, I’m 21+</button>
      <button class="btn btn--outline btn--block" type="button" data-age-no>No, I’m under 21</button>
    </div>
  </div>
  <div data-age-denied hidden>
    <h2 class="age-gate__title" id="age-denied-title" tabindex="-1">Sorry, you can’t enter</h2>
    <p class="age-gate__text" id="age-denied-text">You must be 21 years or older to use this website.</p>
  </div>
</dialog>
<script src="{{ asset('assets/js/age-gate.js') }}?v={{ filemtime(public_path('assets/js/age-gate.js')) }}"></script>
