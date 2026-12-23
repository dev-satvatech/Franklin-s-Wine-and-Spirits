{{-- Inquiries or claims under the search box while typing. Nothing in it means nothing was found. $rows, $search, $all: the list with the same choices --}}
@foreach ($rows as $row)
  <a class="live-search__option" role="option" aria-selected="false" tabindex="-1" href="{{ $row['url'] }}">
    <span class="live-search__text"><strong>{{ $row['title'] }} · {{ $row['name'] }}</strong><small>{{ $row['email'] }} · {{ isset($row['order']) ? 'Order '.$row['order'] : $row['eventDate'] }}</small></span>
    <span class="status status--{{ $row['status']->css() }}">{{ $row['status']->label() }}</span>
  </a>
@endforeach
@if ($rows->isNotEmpty())
  <a class="live-search__option live-search__option--all" role="option" aria-selected="false" tabindex="-1" data-search-all href="{{ $all }}">Show all results for “{{ $search }}”</a>
@endif
