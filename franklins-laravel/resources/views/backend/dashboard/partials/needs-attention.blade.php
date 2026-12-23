{{-- Each opens the products list with the same filter. --}}
<section class="card" aria-labelledby="todo-title" style="gap:6px">
  <h2 class="card__title" id="todo-title" style="margin-bottom:8px">Needs attention</h2>
  <ul class="todo">
    @foreach ([
        ['danger', $attention['out'], 'Out of stock', 'Can’t be ordered on the site', ['stock' => 'some_out']],
        ['warning', $attention['images'], 'Missing product images', 'Showing a placeholder drawing', ['image' => 'missing']],
        ['neutral', $attention['uncategorized'], 'Uncategorized products', 'Not in any category', ['category' => 'none']],
    ] as [$tone, $count, $title, $description, $filter])
      <li>
        <a href="{{ route('admin.products.index', ['status' => 'published'] + $filter) }}">
          <span class="todo__count todo__count--{{ $tone }}">{{ $count }}</span>
          <span class="todo__text"><span class="todo__title">{{ $title }}</span><span class="todo__desc">{{ $description }}</span></span>
          <x-backend.icon name="chevron-right" />
        </a>
      </li>
    @endforeach
  </ul>
</section>
