{{-- Accounts under the search box while typing. Nothing in it means nothing was found. $people, $search --}}
@foreach ($people as $person)
  <a class="live-search__option" role="option" aria-selected="false" tabindex="-1" href="{{ route('admin.staff.show', $person) }}">
    <span class="live-search__text"><strong>{{ $person->fullName() }}</strong><small>{{ $person->email }}</small></span>
    <span class="pill {{ $person->staffRoles()->isEmpty() ? 'pill--neutral' : 'pill--info' }}">{{ $person->staffRoles()->isEmpty() ? 'Customer' : $person->staffRoleLabel() }}</span>
  </a>
@endforeach
@if ($people->isNotEmpty())
  <a class="live-search__option live-search__option--all" role="option" aria-selected="false" tabindex="-1" data-search-all href="{{ route('admin.staff.index', ['q' => $search]) }}">Show all results for “{{ $search }}”</a>
@endif
