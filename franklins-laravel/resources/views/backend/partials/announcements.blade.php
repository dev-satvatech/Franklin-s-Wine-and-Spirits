{{-- Announcements to staff, at the top of every page. $announcements: StaffAnnouncements::show(). --}}
@foreach ($announcements as $announcement)
  <section class="notice notice--{{ $announcement->staff_announcement_type->value }}" aria-labelledby="notice-{{ $announcement->getKey() }}" data-notice>
    <div class="notice__text">
      <span class="pill pill--{{ $announcement->staff_announcement_type->value }}">{{ $announcement->staff_announcement_type->label() }}</span>
      <h2 class="notice__title" id="notice-{{ $announcement->getKey() }}">{{ $announcement->staff_announcement_title }}</h2>
      <p class="notice__body">{!! nl2br(e($announcement->staff_announcement_body)) !!}</p>
    </div>
    @if ($announcement->isSticky())
      {{-- Stays on every page for all staff. Only who manages announcements can end it, for everyone at once. --}}
      @can('notifications.announcements')
        <form method="post" action="{{ route('admin.announcements.resolve', $announcement) }}" data-notice-resolve>
          @csrf
          <button type="submit" class="btn btn--sm btn--secondary" aria-label="Resolve for all staff: {{ $announcement->staff_announcement_title }}">Resolve</button>
        </form>
      @endcan
    @else
      {{-- Already counted as seen, so closing it needs no request. --}}
      <button type="button" class="btn btn--sm btn--secondary" aria-label="Close: {{ $announcement->staff_announcement_title }}" data-notice-close>Close</button>
    @endif
  </section>
@endforeach
