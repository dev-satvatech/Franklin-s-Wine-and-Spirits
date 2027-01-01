{{--
  Ticked by default; unticked and locked while the email about this status is switched off on the Emails page. $status: the new status, $delivery: not a pickup order. $method: who delivers it (DeliveryMethod), because DoorDash's deliveries have their own emails.
  $again: a failed delivery that is sent again. $ticked: false to start unticked. $form: the id of the form it belongs to, when it stands outside that form. $number: only in a list of orders.
--}}
@php
  $template = \App\Enums\EmailTemplate::forOrderStatus($status, $delivery ? \App\Enums\Fulfilment::Delivery : \App\Enums\Fulfilment::Pickup, $again ?? false, $method ?? null);
  $on = app(\App\Services\Emails\EmailTemplates::class)->enabled($template);
  $words = isset($number) ? 'Email customer' : 'Email the customer';
@endphp
<label class="email-check"><input type="checkbox" name="email_customer" value="1" @checked($on && ($ticked ?? true)) @disabled(! $on) @isset($form) form="{{ $form }}" @endisset @isset($number) aria-label="Email the customer about order #{{ $number }}{{ $on ? '' : ', this email is switched off' }}" @endisset> {{ $on ? $words : 'Email is switched off' }}</label>
