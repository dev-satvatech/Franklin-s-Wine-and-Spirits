{{-- The claims form: same fields and choices as on the existing website. Laid out like the
    Wedding and Party form (frontend/pages/party). Checked by DeliveryClaimRequest. --}}
@use('App\Models\DeliveryClaim')

@push('scripts')
  <script src="{{ asset('assets/js/claims.js') }}?v={{ filemtime(public_path('assets/js/claims.js')) }}" defer></script>
@endpush

@php
  $sent = session()->has('claim_sent');
  $claimsUrl = \App\Services\Account\AccountPage::url('claims');
  // Each field: label, kind, then its autocomplete and longest length, or its choices.
  $steps = [
      'About you' => [
          'full_name' => ['Full Name', 'text', 'name', 200],
          'email_address' => ['Email Address', 'email', 'email', 255],
          'phone_number' => ['Phone Number', 'tel', 'tel', 30],
      ],
      'Your order' => [
          'order_number' => ['Order Number', 'text', 'off', 50],
          'delivery_or_shipping' => ['Delivery or Shipping', 'select', DeliveryClaim::METHODS],
          'delivery_address' => ['Delivery Address', 'text', 'street-address', 500],
      ],
      'Your claim' => [
          'claim_type' => ['Claim Type', 'select', DeliveryClaim::TYPES],
          'refund_or_replacement' => ['How can we make it right?', 'select', DeliveryClaim::WANTS],
          'reason_for_request' => ['Reason for Request', 'textarea', null, 2000],
      ],
  ];
@endphp

<form class="party-form claim-form" action="{{ route('delivery-claims.store') }}" method="post" novalidate data-claim-form @if ($sent) hidden @endif>
  @csrf
  {{-- Spam trap: hidden from people. DeliveryClaimRequest drops anything that fills it in. --}}
  <div class="hp" aria-hidden="true">
    <label for="website">Leave this empty</label>
    <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
  </div>

  <p class="claim-form__note">Fields marked <span class="claim-form__star">*</span> are required.</p>
  <p class="error-summary claim-form__alert" role="alert" data-claim-alert @if ($errors->isEmpty()) hidden @endif>{{ $errors->isEmpty() ? '' : 'Please check the marked fields.' }}</p>

  @foreach ($steps as $title => $fields)
    <section class="step" aria-labelledby="claim-step-{{ $loop->iteration }}">
      <h2 class="step__title" id="claim-step-{{ $loop->iteration }}"><span class="step__num" aria-hidden="true">{{ $loop->iteration }}</span>{{ $title }}</h2>
      <div class="field-grid">
        @foreach ($fields as $name => $field)
          @php
            [$label, $kind] = $field;
            $required = $name !== 'refund_or_replacement';
          @endphp
          <div class="field-wrap {{ in_array($name, ['delivery_address', 'reason_for_request'], true) ? 'field-wrap--wide' : 'field-wrap--half' }}">
            <label class="field-wrap__label" for="{{ $name }}">{{ $label }} @if ($required)<span class="claim-form__star" aria-hidden="true">*</span>@endif</label>
            @if ($kind === 'select')
              <span class="select select--block">
                <select id="{{ $name }}" name="{{ $name }}" @required($required) aria-describedby="{{ $name }}-error" @error($name) aria-invalid="true" @enderror>
                  <option value="">Please select...</option>
                  @foreach ($field[2] as $option)
                    <option @selected(old($name) === $option)>{{ $option }}</option>
                  @endforeach
                </select>
                <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chevron-down"></use></svg>
              </span>
            @elseif ($kind === 'textarea')
              <textarea class="field field--area" id="{{ $name }}" name="{{ $name }}" rows="4" maxlength="{{ $field[3] }}" required aria-describedby="{{ $name }}-error" @error($name) aria-invalid="true" @enderror>{{ old($name) }}</textarea>
            @else
              <input class="field" id="{{ $name }}" name="{{ $name }}" type="{{ $kind }}" value="{{ old($name) }}" autocomplete="{{ $field[2] }}" maxlength="{{ $field[3] }}" required aria-describedby="{{ $name }}-error" @error($name) aria-invalid="true" @enderror>
            @endif
            <p class="field-wrap__error" id="{{ $name }}-error" @if (! $errors->has($name)) hidden @endif>{{ $errors->first($name) }}</p>
          </div>
        @endforeach
      </div>
    </section>
  @endforeach

  <div class="party-submit">
    <button class="btn btn--primary btn--lg" type="submit" data-claim-submit><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-send"></use></svg><span data-claim-label>Submit</span></button>
  </div>
</form>

<div class="party-done panel" role="status" tabindex="-1" data-claim-done @if (! $sent) hidden @endif>
  <span class="confirm-hero__icon" aria-hidden="true"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-check"></use></svg></span>
  <div>
    <h2 class="party-done__title">Thanks! We've got your claim.</h2>
    @auth
      <p>Follow its status and read our notes in My Account, under <a href="{{ $claimsUrl }}">Delivery &amp; Shipping Claims</a>.</p>
    @else
      <p>To follow its status and read our notes, sign in or create an account with the email address on your claim<span data-claim-email-wrap @if (! session('claim_sent')) hidden @endif> (<strong data-claim-email>{{ session('claim_sent') }}</strong>)</span>. You will find it in My Account, under <a href="{{ $claimsUrl }}">Delivery &amp; Shipping Claims</a>.</p>
    @endauth
    <p>If you need us sooner, call the store at <a class="nowrap" href="tel:{{ config('store.phone_href') }}">{{ config('store.phone') }}</a>.</p>
  </div>
</div>
