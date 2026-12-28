{{-- $people: accounts with their roles --}}
<div class="table-wrap">
  <table class="table table--orders table--staff">
    <thead>
      <tr>
        <th scope="col">Name</th>
        <th scope="col">Roles</th>
        <th scope="col">Admin Panel</th>
        <th scope="col"><span class="sr-only">Actions</span></th>
      </tr>
    </thead>
    <tbody>
      @foreach ($people as $person)
        <tr>
          <td class="col-wide"><span class="cell-stack"><span><a class="cell-strong" href="{{ route('admin.staff.show', $person) }}">{{ $person->fullName() }}</a>@if ($person->is(auth()->user())) <span class="pill pill--neutral">You</span>@endif</span><small>{{ $person->email }}</small></span></td>
          <td data-label="Roles">
            <span class="role-pills">@forelse ($person->staffRoles() as $role)<span class="pill pill--info">{{ $role->label }}</span>@empty<span class="settings-hint">Customer</span>@endforelse</span>
          </td>
          <td data-label="Admin Panel">{{ $person->isStaff() ? 'Can sign in' : 'No access' }}</td>
          <td class="col-action"><a class="btn btn--sm btn--secondary" href="{{ route('admin.staff.show', $person) }}">{{ Gate::denies('access.assign-roles') || $person->is(auth()->user()) ? 'View' : ($person->staffRoles()->isEmpty() ? 'Give a role' : 'Change roles') }}<span class="sr-only"> {{ $person->fullName() }}</span></a></td>
        </tr>
      @endforeach
    </tbody>
  </table>
</div>
