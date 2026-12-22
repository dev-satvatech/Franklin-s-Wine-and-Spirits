{{-- Ticked by default. $form: the id of the form it belongs to, when it stands outside that form. --}}
<label class="email-check"><input type="checkbox" name="email_customer" value="1" checked @isset($form) form="{{ $form }}" @endisset> Email the customer</label>
