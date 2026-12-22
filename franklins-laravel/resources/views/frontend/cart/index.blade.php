{{--
    Cart (from cart.html). Rendered from the server cart (App\Services\Cart\CartService) with today's
    BottlePOS prices and stock; tax is worked out per line (D049). order.js sends the small forms (quantity,
    remove, pickup or delivery) in the background and swaps in the new cart body from the server's answer, so
    the page needs no client-side maths. Without JavaScript the forms post and the page reloads.

    $summary: App\Services\Cart\CartSummary for the chosen pickup or delivery
--}}
@extends('frontend.layouts.app')

@section('title', 'Your cart | Franklin\'s Wine and Spirits')

@push('meta')
  <meta name="description" content="Your cart at Franklin's Wine and Spirits, Lebanon, TN.">
  <meta name="robots" content="noindex, nofollow">
@endpush

@push('scripts')
  <script src="{{ asset('assets/js/order.js') }}?v={{ filemtime(public_path('assets/js/order.js')) }}" defer></script>
@endpush

@section('content')
<main id="main" class="container cart-page" data-cart>
  <h1 class="page-title cart-page__title">Your cart</h1>

  <p class="visually-hidden" role="status" aria-live="polite" data-cart-status></p>
  <div data-cart-region>
    @include('frontend.cart.partials.body')
  </div>
</main>
@endsection
