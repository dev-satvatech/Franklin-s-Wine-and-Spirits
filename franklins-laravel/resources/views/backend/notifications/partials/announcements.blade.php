{{-- The history of announcements, as this person knows them. $announcements, $user --}}
@inject('text', 'App\Services\Admin\OrderText')
@if ($announcements->isEmpty())
  <div class="empty">
    <strong>No announcements yet</strong>
    <span>Messages from admins to staff will show up here.</span>
  </div>
@else
  <ul class="feed" role="list">
    @foreach ($announcements as $a)
      @php
        $read = $a->reads->first();
        $seen = $read?->staff_announcement_read_seen_at;
        $day = fn ($time) => $text->local($time)->format('M j, Y g:i A');
      @endphp
      <li class="feed__item">
        <div class="feed__text">
          <p class="feed__title">
            <strong>{{ $a->staff_announcement_title }}</strong>
            <span class="pill pill--{{ $a->staff_announcement_type->value }}">{{ $a->staff_announcement_type->label() }}</span>
            <span class="pill pill--neutral">{{ $a->staff_announcement_display->label() }}</span>
            @if ($a->isSticky())<span class="pill pill--dot pill--{{ $a->isResolved() ? 'neutral' : 'success' }}">{{ $a->isResolved() ? 'Resolved' : 'Active' }}</span>@endif
          </p>
          <p class="feed__body">{!! nl2br(e($a->staff_announcement_body)) !!}</p>
          <p class="feed__meta">
            {{ collect([
                'Posted '.$day($a->staff_announcement_created_at).($a->author ? ' by '.$a->author->fullName() : ''),
                $seen ? 'You saw it '.$day($seen) : null,
                $a->isResolved() ? 'Resolved '.$day($a->staff_announcement_resolved_at).($a->resolver ? ' by '.$a->resolver->fullName() : '') : null,
            ])->filter()->implode(' · ') }}
          </p>
        </div>
      </li>
    @endforeach
  </ul>
@endif

@include('backend.partials.pager', ['orders' => $announcements, 'noun' => 'announcement'])
