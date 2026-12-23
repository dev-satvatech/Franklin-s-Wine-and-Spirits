{{-- The open tab's list. Drawn again by admin-notifications.js after each button. --}}
@if ($tab === 'announcements')
  @include('backend.notifications.partials.announcements')
@else
  @include('backend.notifications.partials.orders')
@endif
