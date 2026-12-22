{{-- Makes the Show/Hide buttons of <x-frontend.field :reveal="true"> work. Used by the account pages and the checkout sign-in box. --}}
@push('scripts')
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      // Show/Hide password buttons. The form always sends the field as a password field.
      document.querySelectorAll('[data-reveal]').forEach(function (button) {
        var input = document.getElementById(button.getAttribute('aria-controls'));
        var text = button.querySelector('[data-reveal-text]');
        if (!input) return;
        button.hidden = false;
        button.addEventListener('click', function () {
          var show = input.type === 'password';
          input.type = show ? 'text' : 'password';
          text.textContent = show ? 'Hide' : 'Show';
        });
        if (input.form) input.form.addEventListener('submit', function () {
          input.type = 'password';
          text.textContent = 'Show';
        });
      });
    });
  </script>
@endpush
