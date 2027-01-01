{{-- The Tip card, above the order notes; only while tips are switched on (Store Settings card). The custom amount shows when
     Custom is chosen (styles.css, .tip). order.js keeps the amount and the order summary up to date.
     $tip: CheckoutController::tip(); $err: the page's first error of a field --}}
<section class="step" aria-labelledby="step-tip" data-tip data-tip-max="{{ $tip['max'] }}" data-tip-message="{{ $tip['message'] }}">
  <h2 class="step__title" id="step-tip" tabindex="-1"><span class="step__num" aria-hidden="true">5</span>Tip <span class="field-wrap__opt">(optional)</span></h2>
  <div class="tip">
    <fieldset class="tip__choices" aria-describedby="tip-hint">
      <legend class="visually-hidden">Add a tip</legend>
      @foreach ($tip['choices'] as $value => $label)
        <label class="tip__choice">
          <input type="radio" name="tip" value="{{ $value }}" @checked((string) $value === $tip['choice']) data-tip-choice>
          <span class="tip__box">{{ $label }}</span>
        </label>
      @endforeach
    </fieldset>
    <p class="tip__amount"><span class="visually-hidden">Tip amount: </span><output data-tip-amount>{{ $tip['amount'] }}</output></p>
    <div class="tip__custom">
      <label class="visually-hidden" for="tip-custom">Custom tip in dollars</label>
      <div class="tip__row">
        <span class="tip__field"><span class="tip__sign" aria-hidden="true">$</span><input class="field" id="tip-custom" name="tip_custom" type="text" inputmode="decimal" maxlength="12" placeholder="Custom tip" autocomplete="off" value="{{ $tip['custom'] }}" aria-describedby="tip-hint tip-custom-error" @if ($err('tip_custom')) aria-invalid="true" @endif></span>
        <button class="btn btn--primary tip__apply" type="button" data-tip-apply>Apply</button>
      </div>
      <p class="field-wrap__error" id="tip-custom-error" data-error-for="tip-custom" @if (! $err('tip_custom')) hidden @endif>{{ $err('tip_custom') }}</p>
    </div>
    <p class="field-wrap__hint tip__hint" id="tip-hint"><span class="tip__hint-percent">Percentages are of your item subtotal.</span><span class="tip__hint-custom">A flat dollar amount. Enter 0 for no tip.</span></p>
  </div>
</section>
