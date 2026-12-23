{{-- What the search finds while typing. Nothing in it means nothing was found. $rows, $search, $all: the address of the whole list --}}
@foreach ($rows as $row)
  <a class="live-search__option" role="option" aria-selected="false" tabindex="-1" href="{{ $row['url'] }}">
    <span class="live-search__text"><strong>{{ $row['title'] }}</strong><small>{{ $row['note'] }}</small></span>
    <span class="status status--{{ $row['css'] }}">{{ $row['status'] }}</span>
  </a>
@endforeach
@if ($rows->isNotEmpty())
  <a class="live-search__option live-search__option--all" role="option" aria-selected="false" tabindex="-1" data-search-all href="{{ $all }}">Show all results for “{{ $search }}”</a>
@endif
