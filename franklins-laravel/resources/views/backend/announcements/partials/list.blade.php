{{-- $announcements: StaffAnnouncements::managed() --}}
@inject('text', 'App\Services\Admin\OrderText')
@if ($announcements->isEmpty())
  <div class="empty">
    <strong>No announcements yet</strong>
    <span>Choose “New announcement” to write the first one.</span>
  </div>
@else
  <div class="table-wrap">
    <table class="table table--orders table--news">
      <thead>
        <tr>
          <th scope="col">Announcement</th>
          <th scope="col">Type</th>
          <th scope="col">Shown</th>
          <th scope="col">Status</th>
          <th scope="col">Seen</th>
          <th scope="col">Dismissed</th>
          <th scope="col" class="col-action"><span class="sr-only">Actions</span></th>
        </tr>
      </thead>
      <tbody>
        @foreach ($announcements as $a)
          <tr>
            <td data-label="Announcement" class="col-wide"><span class="cell-stack"><span class="cell-strong">{{ $a->staff_announcement_title }}</span><small>{{ $text->local($a->staff_announcement_created_at)->format('M j, Y') }}@if ($a->author), {{ $a->author->fullName() }}@endif</small></span></td>
            <td data-label="Type"><span class="pill pill--{{ $a->staff_announcement_type->value }}">{{ $a->staff_announcement_type->label() }}</span></td>
            <td data-label="Shown">{{ $a->staff_announcement_display->label() }}</td>
            <td data-label="Status"><span class="pill pill--dot pill--{{ $a->isResolved() ? 'neutral' : 'success' }}">{{ $a->isResolved() ? 'Resolved' : 'Active' }}</span></td>
            <td data-label="Seen">{{ $a->seen_count }}</td>
            <td data-label="Dismissed">{{ $a->isSticky() ? $a->dismissed_count : '—' }}</td>
            <td class="col-action">
              <div class="actions">
                <form method="post" action="{{ route($a->isResolved() ? 'admin.announcements.reopen' : 'admin.announcements.resolve', $a) }}" data-live-form>
                  @csrf
                  <button type="submit" class="btn btn--sm btn--secondary" aria-label="{{ $a->isResolved() ? 'Reopen' : 'Resolve' }}: {{ $a->staff_announcement_title }}">{{ $a->isResolved() ? 'Reopen' : 'Resolve' }}</button>
                </form>
                <a class="btn btn--sm btn--secondary" href="{{ route('admin.announcements.edit', $a) }}" aria-label="Edit: {{ $a->staff_announcement_title }}">Edit</a>
                <form method="post" action="{{ route('admin.announcements.destroy', $a) }}" data-live-form data-confirm="Delete “{{ $a->staff_announcement_title }}”?">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn--sm btn--secondary" aria-label="Delete: {{ $a->staff_announcement_title }}">Delete</button>
                </form>
              </div>
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endif

@include('backend.partials.pager', ['orders' => $announcements, 'noun' => 'announcement'])
