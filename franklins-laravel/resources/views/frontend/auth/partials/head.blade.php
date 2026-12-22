{{-- Shared <head> additions for account pages: the small account stylesheet and form script. --}}
@push('scripts')
  <link rel="stylesheet" href="{{ asset('assets/css/auth.css') }}?v={{ filemtime(public_path('assets/css/auth.css')) }}">
  <script>
    // Move focus to the error summary after a failed submit, so keyboard and screen reader users hear it.
    document.addEventListener('DOMContentLoaded', function () {
      var summary = document.querySelector('[data-autofocus]');
      if (summary) summary.focus();
    });
  </script>
@endpush
@include('frontend.partials.password-reveal')
