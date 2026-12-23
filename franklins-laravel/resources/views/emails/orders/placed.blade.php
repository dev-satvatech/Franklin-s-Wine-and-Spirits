{{-- Order email to the customer or, with $forStore, to the store (App\Mail\OrderPlaced). --}}
<x-emails.layout :title="$forStore ? 'New web order '.$o['number'] : 'Thanks, '.$o['firstName'].'! Your order is in.'">
  @unless ($forStore)
    <p style="margin:0 0 16px;">Order <strong>{{ $o['number'] }}</strong> at {{ config('store.name') }}.</p>
  @endunless
  <p style="margin:0 0 16px;"><strong>{{ $o['whenTitle'] }}:</strong> {{ $o['when'] }}</p>
  <p style="margin:0 0 16px;"><strong>Payment:</strong> {{ $o['payment'] }}</p>
  <p style="margin:0;">You must be 21 or older. We check a valid photo ID {{ $o['idWhere'] }}.</p>

  <x-emails.order-details :o="$o" />

  @if ($inAccount && ! $forStore)
    <p style="margin:28px 0 0;">You already have an account with us, so we added this order to it. <a href="{{ route('account.orders') }}" style="color:#5a192c;">Sign in to see it</a>.</p>
  @endif
  @unless ($forStore)
    <p style="margin:28px 0 0;">Questions or need to cancel? Call us at {{ config('store.phone') }}.</p>
  @endunless
</x-emails.layout>
