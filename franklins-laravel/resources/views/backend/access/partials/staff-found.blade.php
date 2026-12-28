{{-- What the search found. $search, $found: accounts, or null when the search is too short, $more: there are more, $minLength --}}
@if ($found?->isNotEmpty())
  @include('backend.access.partials.staff-table', ['people' => $found])
  @if ($more)<p class="settings-hint staff-note">There are more. Type more of the name or the email address.</p>@endif
  <span class="sr-only" data-list-summary>{{ $found->count() }} {{ Str::plural('account', $found->count()) }} found</span>
@elseif ($search !== '')
  <p class="settings-hint staff-note" role="status">{{ $found ? 'No account matches “'.$search.'”.' : 'Type at least '.$minLength.' letters.' }}</p>
@endif
