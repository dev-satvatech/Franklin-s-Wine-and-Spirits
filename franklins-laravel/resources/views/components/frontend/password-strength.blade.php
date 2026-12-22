{{--
  Weak / Medium / Strong under a new password field, kept up to date by password-strength.js (load it on the page).
  Hidden without JavaScript.
  Usage: <x-frontend.password-strength for="new-password" personal="first-name last-name email" />
  for: the password field's ID; personal: IDs of the customer's name and email fields, which make a password weaker.
--}}
@props(['for', 'personal' => ''])
<div class="strength" data-strength="{{ $for }}" data-strength-personal="{{ $personal }}" hidden>
  <div class="strength__bars" aria-hidden="true"><span></span><span></span><span></span></div>
  <p class="strength__text" role="status">Password strength: <span class="strength__label" data-strength-label></span> <span data-strength-tip>type a password to check it.</span></p>
</div>
