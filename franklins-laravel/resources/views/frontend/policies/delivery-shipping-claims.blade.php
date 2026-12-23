{{-- The claims form: same fields and choices as on the existing website. Checked by DeliveryClaimRequest. --}}
@use('App\Models\DeliveryClaim')

@push('scripts')
  <script src="{{ asset('assets/js/claims.js') }}?v={{ filemtime(public_path('assets/js/claims.js')) }}" defer></script>
@endpush

@php
  $sent = session('claim_sent');
  $inputs = [
      'full_name' => ['Full Name', 'text', 'name', 200],
      'email_address' => ['Email Address', 'email', 'email', 255],
      'phone_number' => ['Phone Number', 'tel', 'tel', 30],
      'order_number' => ['Order Number', 'text', 'off', 50],
      'delivery_address' => ['Delivery Address', 'text', 'street-address', 500],
  ];
  $selects = [
      'delivery_or_shipping' => ['Delivery or Shipping', DeliveryClaim::METHODS, true],
      'claim_type' => ['Claim Type', DeliveryClaim::TYPES, true],
      'refund_or_replacement' => ['How can we make it right?', DeliveryClaim::WANTS, false],
  ];
@endphp

<form class="claim-form" action="{{ route('delivery-claims.store') }}" method="post" novalidate data-claim-form @if ($sent) hidden @endif>
  @csrf
  {{-- Spam trap: hidden from people. DeliveryClaimRequest drops anything that fills it in. --}}
  <div class="hp" aria-hidden="true">
    <label for="website">Leave this empty</label>
    <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
  </div>

  <p class="claim-form__alert" role="alert" data-claim-alert hidden></p>
  <p class="claim-form__note">Fields marked <span class="claim-form__star">*</span> are required.</p>

  <div class="field-grid">
    @foreach ($inputs as $name => [$label, $type, $autocomplete, $max])
      <div class="field-wrap @if ($name === 'delivery_address') field-wrap--wide @endif">
        <label class="field-wrap__label" for="{{ $name }}">{{ $label }} <span class="claim-form__star" aria-hidden="true">*</span></label>
        <input class="field" id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name) }}" autocomplete="{{ $autocomplete }}" maxlength="{{ $max }}" required aria-describedby="{{ $name }}-error" @error($name) aria-invalid="true" @enderror>
        <p class="field-wrap__error" id="{{ $name }}-error" @if (! $errors->has($name)) hidden @endif>{{ $errors->first($name) }}</p>
      </div>
    @endforeach

    @foreach ($selects as $name => [$label, $options, $required])
      @if ($name === 'refund_or_replacement')
        <div class="field-wrap field-wrap--wide">
          <label class="field-wrap__label" for="reason_for_request">Reason for Request <span class="claim-form__star" aria-hidden="true">*</span></label>
          <textarea class="field field--area" id="reason_for_request" name="reason_for_request" rows="5" maxlength="2000" required aria-describedby="reason_for_request-error" @error('reason_for_request') aria-invalid="true" @enderror>{{ old('reason_for_request') }}</textarea>
          <p class="field-wrap__error" id="reason_for_request-error" @if (! $errors->has('reason_for_request')) hidden @endif>{{ $errors->first('reason_for_request') }}</p>
        </div>
      @endif
      <div class="field-wrap">
        <label class="field-wrap__label" for="{{ $name }}">{{ $label }} @if ($required)<span class="claim-form__star" aria-hidden="true">*</span>@endif</label>
        <span class="select select--block">
          <select id="{{ $name }}" name="{{ $name }}" @required($required) aria-describedby="{{ $name }}-error" @error($name) aria-invalid="true" @enderror>
            <option value="">Please select...</option>
            @foreach ($options as $option)
              <option @selected(old($name) === $option)>{{ $option }}</option>
            @endforeach
          </select>
          <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chevron-down"></use></svg>
        </span>
        <p class="field-wrap__error" id="{{ $name }}-error" @if (! $errors->has($name)) hidden @endif>{{ $errors->first($name) }}</p>
      </div>
    @endforeach
  </div>

  <button class="btn btn--primary btn--lg" type="submit" data-claim-submit>Submit</button>
</form>

<div class="claim-done" role="status" tabindex="-1" data-claim-done @if (! $sent) hidden @endif>
  <h2>Thanks! We've got your claim.</h2>
  <p>If you need us sooner, call the store at <a class="nowrap" href="tel:{{ config('store.phone_href') }}">{{ config('store.phone') }}</a>.</p>
</div>
