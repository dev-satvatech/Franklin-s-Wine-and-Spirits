{{-- Shared <head> additions for account pages: never indexed, plus the small account stylesheet. --}}
@push('meta')
  <meta name="robots" content="noindex, nofollow">
@endpush

@push('scripts')
  <link rel="stylesheet" href="{{ asset('assets/css/auth.css') }}">
  <script>
    // Move focus to the error summary after a failed submit, so keyboard and screen reader users hear it.
    document.addEventListener('DOMContentLoaded', function () {
      var summary = document.querySelector('[data-autofocus]');
      if (summary) summary.focus();
    });
  </script>
@endpush
