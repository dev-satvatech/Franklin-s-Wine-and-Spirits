{{-- Shared <head> additions for account pages: never indexed, plus the small account stylesheet. --}}
@push('meta')
  <meta name="robots" content="noindex, nofollow">
@endpush

@push('scripts')
  <link rel="stylesheet" href="{{ asset('assets/css/auth.css') }}?v={{ filemtime(public_path('assets/css/auth.css')) }}">
  <script>
    // Move focus to the error summary after a failed submit, so keyboard and screen reader users hear it.
    document.addEventListener('DOMContentLoaded', function () {
      var summary = document.querySelector('[data-autofocus]');
      if (summary) summary.focus();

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
        if (input.form) input.form.addEventListener('submit', function () { input.type = 'password'; });
      });
    });
  </script>
@endpush
