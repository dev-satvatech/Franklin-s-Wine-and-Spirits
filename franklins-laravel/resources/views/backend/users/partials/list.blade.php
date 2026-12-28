{{-- One page of users. Drawn again when the search or a filter changes. $users: rows of UserListing --}}
@if ($users->isEmpty())
  <div class="empty">
    <strong>No users here</strong>
    <span>Users that match this search, role and status will show up here.</span>
  </div>
@else
  <div class="table-wrap">
    <table class="table table--orders table--customers">
      <thead>
        <tr>
          <th scope="col">User</th>
          <th scope="col">Phone</th>
          <th scope="col">Roles</th>
          <th scope="col">Status</th>
          <th scope="col">Email</th>
          <th scope="col">Registered</th>
          <th scope="col" class="col-action"><span class="sr-only">Actions</span></th>
        </tr>
      </thead>
      <tbody>
        @foreach ($users as $user)
          <tr>
            <td data-label="User" class="col-wide"><span class="cell-stack"><span><a class="cell-strong" href="{{ $user['url'] }}">{{ $user['name'] }}</a>@if ($user['id'] === auth()->id()) <span class="pill pill--neutral">You</span>@endif</span><small>{{ $user['email'] }}</small></span></td>
            <td data-label="Phone">{{ $user['phone'] }}</td>
            <td data-label="Roles"><span class="role-pills">@forelse ($user['roles'] as $role)<span class="pill pill--info">{{ $role }}</span>@empty<span class="pill pill--neutral">Customer</span>@endforelse</span></td>
            <td data-label="Status"><span class="pill pill--dot pill--{{ $user['blocked'] ? 'danger' : 'success' }}">{{ $user['blocked'] ? 'Blocked' : 'Active' }}</span></td>
            <td data-label="Email"><span class="pill pill--{{ $user['verified'] ? 'success' : 'neutral' }}">{{ $user['verified'] ? 'Confirmed' : 'Not confirmed' }}</span></td>
            <td data-label="Registered">{{ $user['registered'] }}</td>
            <td class="col-action"><div class="actions"><a href="{{ $user['url'] }}" class="btn btn--sm btn--secondary">View<span class="sr-only"> {{ $user['name'] }}</span></a></div></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endif

@include('backend.partials.pager', ['orders' => $users, 'noun' => 'user'])
