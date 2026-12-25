{{-- $notifications: a page of StaffInbox rows, $unreadOnly, $unread --}}
<div class="feed__bar">
  <nav class="feed__filter" aria-label="Show">
    <a class="btn btn--sm btn--secondary" href="{{ route('admin.notifications.index') }}" @unless ($unreadOnly) aria-current="page" @endunless>All</a>
    <a class="btn btn--sm btn--secondary" href="{{ route('admin.notifications.index', ['unread' => 1]) }}" @if ($unreadOnly) aria-current="page" @endif>Unread ({{ $unread }})</a>
  </nav>
  @if ($unread > 0)
    <form method="post" action="{{ route('admin.notifications.read-all') }}" data-live-form>
      @csrf
      <button type="submit" class="btn btn--sm btn--secondary">Mark all as read</button>
    </form>
  @endif
</div>

@if ($notifications->isEmpty())
  <div class="empty">
    <strong>{{ $unreadOnly ? 'Nothing unread' : 'No notifications yet' }}</strong>
    <span>{{ $unreadOnly ? 'You have read everything.' : 'New and changed orders and event bookings, new inquiries, and claims that need your action, will show up here.' }}</span>
  </div>
@else
  <ul class="feed" role="list">
    @foreach ($notifications as $n)
      <li @class(['feed__item', 'is-unread' => $n['unread']])>
        <div class="feed__text">
          <p class="feed__title">
            <a href="{{ route('admin.notifications.open', $n['id']) }}">{{ $n['title'] }}</a>
            @if ($n['type'])<span class="pill pill--{{ $n['type']->pill() }}">{{ $n['type']->label() }}</span>@endif
            @if ($n['unread'])<span class="pill pill--info">Unread</span>@endif
          </p>
          @if ($n['body'] !== '')<p class="feed__body">{{ $n['body'] }}</p>@endif
          <p class="feed__meta"><time datetime="{{ $n['iso'] }}">{{ $n['when'] }}</time></p>
        </div>
        @if ($n['unread'])
          <form method="post" action="{{ route('admin.notifications.read', $n['id']) }}" data-live-form>
            @csrf
            <button type="submit" class="btn btn--sm btn--secondary" aria-label="Mark as read: {{ $n['title'] }}">Mark as read</button>
          </form>
        @endif
      </li>
    @endforeach
  </ul>
@endif

@include('backend.partials.pager', ['orders' => $notifications, 'noun' => 'notification'])
