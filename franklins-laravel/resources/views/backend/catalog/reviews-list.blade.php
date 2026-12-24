{{-- One page of reviews. Drawn again when a filter or a review's status changes. $rows: ReviewListing's rows. --}}
@use('App\Enums\ReviewStatus')
@if ($rows->isEmpty())
  @include('backend.catalog.partials.empty', ['nouns' => 'reviews'])
@else
  <div class="table-wrap">
    <table class="table table--orders table--catalog table--reviews">
      <thead>
        <tr>
          <th scope="col">Rating</th>
          <th scope="col">Review</th>
          <th scope="col">Product</th>
          <th scope="col">Customer</th>
          <th scope="col">Written</th>
          <th scope="col">Status</th>
          @can('moderate-reviews')<th scope="col"><span class="sr-only">Actions</span></th>@endcan
        </tr>
      </thead>
      <tbody>
        @foreach ($rows as $row)
          <tr>
            <td data-label="Rating" class="col-rating"><span @class(['stars', 'stars--low' => $row['rating'] < 3]) role="img" aria-label="{{ $row['rating'] }} of 5 stars">{{ str_repeat('★', $row['rating']) }}<span>{{ str_repeat('★', 5 - $row['rating']) }}</span></span></td>
            <td data-label="Review" class="col-wide col-review">
              @if ($row['comment'] === '')
                <span class="info__muted">No words, only a rating</span>
              @elseif ($row['preview'] === null)
                <p class="review-words">{{ $row['comment'] }}</p>
              @else
                <details class="read-more">
                  <summary><span class="read-more__preview">{{ $row['preview'] }}</span> <span class="read-more__open">Read more</span><span class="read-more__close">Show less</span></summary>
                  <p class="review-words">{{ $row['comment'] }}</p>
                </details>
              @endif
              @if ($row['edited'])<small class="info__muted">Edited by the customer</small>@endif
            </td>
            <td data-label="Product" class="col-name"><a class="cell-link" href="{{ $row['productUrl'] }}">{{ $row['product'] }}</a></td>
            <td data-label="Customer" class="col-name"><span class="cell-stack">@if ($row['customerUrl'])<a class="cell-link" href="{{ $row['customerUrl'] }}">{{ $row['customer'] }}</a>@else<span>{{ $row['customer'] }}</span>@endif<small>{{ $row['email'] }}</small></span></td>
            <td data-label="Written" class="col-date">{{ $row['written'] }}</td>
            <td data-label="Status"><span class="status status--{{ $row['state']->css() }}">{{ $row['state']->label() }}</span></td>
            @can('moderate-reviews')
              <td class="col-action">
                <form method="post" action="{{ route('admin.reviews.status', $row['id']) }}" class="actions" data-row-status data-failed="The review was not changed">
                  @csrf
                  <input type="hidden" name="seen" value="{{ $row['seen'] ?? 0 }}">
                  @if ($row['state'] !== ReviewStatus::Published)
                    <button type="submit" name="status" value="{{ ReviewStatus::Published->value }}" class="btn btn--sm btn--secondary">{{ $row['state'] === ReviewStatus::Pending ? 'Approve' : 'Enable' }}<span class="sr-only"> the review by {{ $row['customer'] }}</span></button>
                  @endif
                  @if ($row['state'] !== ReviewStatus::Hidden)
                    <button type="submit" name="status" value="{{ ReviewStatus::Hidden->value }}" class="btn btn--sm btn--danger-outline">Disable<span class="sr-only"> the review by {{ $row['customer'] }}</span></button>
                  @endif
                </form>
              </td>
            @endcan
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endif

@include('backend.partials.pager', ['orders' => $rows, 'noun' => 'review'])
