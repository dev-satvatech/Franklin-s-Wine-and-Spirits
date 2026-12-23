{{-- $notifications: SiteNotifications::managed() --}}
@inject('text', 'App\Services\Admin\OrderText')
@if ($notifications->isEmpty())
  <div class="empty">
    <strong>No notifications yet</strong>
    <span>Choose “New notification” to write the first one.</span>
  </div>
@else
  <div class="table-wrap">
    <table class="table table--orders table--news">
      <thead>
        <tr>
          <th scope="col">Notification</th>
          <th scope="col">Link</th>
          <th scope="col">Status</th>
          <th scope="col">Published</th>
          <th scope="col" class="col-action"><span class="sr-only">Actions</span></th>
        </tr>
      </thead>
      <tbody>
        @foreach ($notifications as $n)
          <tr>
            <td data-label="Notification" class="col-wide">
              <span class="news-cell">
                @if ($n->imageUrl())<img src="{{ $n->imageUrl() }}" alt="" width="64" height="48" loading="lazy">@else<span class="news-cell__none" aria-hidden="true"></span>@endif
                <span class="cell-stack"><span class="cell-strong">{{ $n->site_notification_title }}</span><small>{{ Str::limit($n->site_notification_body, 90) }}</small></span>
              </span>
            </td>
            <td data-label="Link">{{ $n->site_notification_url ? Str::limit($n->site_notification_url, 28) : '—' }}</td>
            <td data-label="Status"><span class="pill pill--dot pill--{{ $n->isPublished() ? 'success' : 'neutral' }}">{{ $n->isPublished() ? 'Published' : 'Hidden' }}</span></td>
            <td data-label="Published">{{ $n->isPublished() ? $text->local($n->site_notification_published_at)->format('M j, Y') : '—' }}</td>
            <td class="col-action">
              <div class="actions">
                <form method="post" action="{{ route($n->isPublished() ? 'admin.site-notifications.hide' : 'admin.site-notifications.publish', $n) }}" data-live-form>
                  @csrf
                  <button type="submit" class="btn btn--sm btn--secondary" aria-label="{{ $n->isPublished() ? 'Hide' : 'Publish' }}: {{ $n->site_notification_title }}">{{ $n->isPublished() ? 'Hide' : 'Publish' }}</button>
                </form>
                <a class="btn btn--sm btn--secondary" href="{{ route('admin.site-notifications.edit', $n) }}" aria-label="Edit: {{ $n->site_notification_title }}">Edit</a>
                <form method="post" action="{{ route('admin.site-notifications.destroy', $n) }}" data-live-form data-confirm="Delete “{{ $n->site_notification_title }}”?">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn--sm btn--secondary" aria-label="Delete: {{ $n->site_notification_title }}">Delete</button>
                </form>
              </div>
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endif

@include('backend.partials.pager', ['orders' => $notifications, 'noun' => 'notification'])
