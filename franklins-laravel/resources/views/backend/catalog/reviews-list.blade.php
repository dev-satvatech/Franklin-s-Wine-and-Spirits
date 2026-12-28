{{-- One page of reviews. Drawn again when a filter or a review's status changes. $rows: ReviewListing's rows. --}}
@use('App\Enums\ReviewStatus')
@if ($rows->isEmpty())
  @include('backend.catalog.partials.empty', ['nouns' => 'reviews'])
@else
  @can('reviews.manage')
    {{-- For the ticked rows, whose boxes belong to this form. CSS shows it once a row is ticked. --}}
    <form method="post" action="{{ route('admin.reviews.bulk') }}" id="review-bulk" class="bulk" data-review-bulk>
      @csrf
      <span class="bulk__count" role="status"><strong data-selected-count>0</strong> selected</span>
      <button type="submit" name="bulk_action" value="enable" class="btn btn--sm btn--secondary">Enable</button>
      <button type="submit" name="bulk_action" value="disable" class="btn btn--sm btn--secondary">Disable</button>
      <button type="submit" name="bulk_action" value="delete" class="btn btn--sm btn--danger-outline">Delete</button>
      <button type="reset" class="btn btn--sm btn--link">Clear</button>
    </form>
  @endcan
  <div class="table-wrap">
    <table class="table table--orders table--catalog table--reviews">
      <thead>
        <tr>
          @can('reviews.manage')<th scope="col" class="col-check"><input type="checkbox" data-check-all form="review-bulk" aria-label="Select every review on this page"></th>@endcan
          <th scope="col">Rating</th>
          <th scope="col">Review</th>
          <th scope="col">Product</th>
          <th scope="col">Customer</th>
          <th scope="col">Written</th>
          <th scope="col">Status</th>
          @can('reviews.manage')<th scope="col"><span class="sr-only">Actions</span></th>@endcan
        </tr>
      </thead>
      <tbody>
        @foreach ($rows as $row)
          <tr>
            @can('reviews.manage')<td class="col-check"><input type="checkbox" class="row-check" name="reviews[{{ $row['id'] }}]" value="{{ $row['seen'] ?? 0 }}" form="review-bulk" aria-label="Select the review by {{ $row['customer'] }}"></td>@endcan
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
              @if ($row['edited'])<small class="info__muted">{{ $row['edited'] }}</small>@endif
            </td>
            <td data-label="Product" class="col-name"><x-backend.link can="products.view" :href="$row['productUrl']" class="cell-link">{{ $row['product'] }}</x-backend.link></td>
            <td data-label="Customer" class="col-name"><span class="cell-stack">@if ($row['customerUrl'])<a class="cell-link" href="{{ $row['customerUrl'] }}">{{ $row['customer'] }}</a>@else<span>{{ $row['customer'] }}</span>@endif @if ($row['email'])<small>{{ $row['email'] }}</small>@endif @if ($row['addedByStaff'])<small>Added by staff</small>@endif</span></td>
            <td data-label="Written" class="col-date">{{ $row['written'] }}</td>
            <td data-label="Status"><span class="status status--{{ $row['state']->css() }}">{{ $row['state']->label() }}</span></td>
            @can('reviews.manage')
              <td class="col-action">
                <div class="row-actions">
                <a class="btn btn--sm btn--secondary" href="{{ $row['url'] }}">Edit<span class="sr-only"> the review by {{ $row['customer'] }}</span></a>
                <form method="post" action="{{ route('admin.reviews.status', $row['id']) }}" class="actions" data-review-status>
                  @csrf
                  <input type="hidden" name="seen" value="{{ $row['seen'] ?? 0 }}">
                  @if ($row['state'] !== ReviewStatus::Published)
                    <button type="submit" name="status" value="{{ ReviewStatus::Published->value }}" class="btn btn--sm btn--secondary">{{ $row['state'] === ReviewStatus::Pending ? 'Approve' : 'Enable' }}<span class="sr-only"> the review by {{ $row['customer'] }}</span></button>
                  @endif
                  @if ($row['state'] !== ReviewStatus::Hidden)
                    <button type="submit" name="status" value="{{ ReviewStatus::Hidden->value }}" class="btn btn--sm btn--danger-outline">Disable<span class="sr-only"> the review by {{ $row['customer'] }}</span></button>
                  @endif
                </form>
                </div>
              </td>
            @endcan
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endif

@include('backend.partials.pager', ['orders' => $rows, 'noun' => 'review'])
