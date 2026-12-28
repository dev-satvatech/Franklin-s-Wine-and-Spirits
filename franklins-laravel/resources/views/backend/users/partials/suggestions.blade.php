{{-- Users under the search box while typing. Nothing in it means nothing was found. $users, $filters --}}
@foreach ($users as $user)
  <a class="live-search__option" role="option" aria-selected="false" tabindex="-1" href="{{ $user['url'] }}">
    <span class="live-search__text"><strong>{{ $user['name'] }}</strong><small>{{ $user['email'] }}</small></span>
    @if ($user['blocked'])<span class="pill pill--dot pill--danger">Blocked</span>@else<span class="pill {{ $user['roles'] ? 'pill--info' : 'pill--neutral' }}">{{ $user['roles'][0] ?? 'Customer' }}</span>@endif
  </a>
@endforeach
@if ($users->isNotEmpty())
  <a class="live-search__option live-search__option--all" role="option" aria-selected="false" tabindex="-1" data-search-all href="{{ route('admin.users.index', $filters->query()) }}">Show all results for “{{ $filters->search }}”</a>
@endif
