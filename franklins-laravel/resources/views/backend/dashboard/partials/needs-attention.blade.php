{{-- These open the products page, filtered, once it is built. --}}
<section class="card" aria-labelledby="todo-title" style="gap:6px">
  <h2 class="card__title" id="todo-title" style="margin-bottom:8px">Needs attention</h2>
  <ul class="todo">
    @foreach ([
        ['danger', $attention['out'], 'Out of stock', 'Can’t be ordered on the site'],
        ['warning', $attention['images'], 'Missing product images', 'Showing a placeholder drawing'],
        ['neutral', $attention['uncategorized'], 'Uncategorized products', 'Not in any category'],
    ] as [$tone, $count, $title, $description])
      <li>
        <a role="link" aria-disabled="true" title="The products page is coming later">
          <span class="todo__count todo__count--{{ $tone }}">{{ $count }}</span>
          <span class="todo__text"><span class="todo__title">{{ $title }}</span><span class="todo__desc">{{ $description }}</span></span>
          <x-backend.icon name="chevron-right" />
        </a>
      </li>
    @endforeach
  </ul>
</section>
