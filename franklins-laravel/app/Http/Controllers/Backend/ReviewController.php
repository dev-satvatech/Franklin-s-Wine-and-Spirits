<?php

namespace App\Http\Controllers\Backend;

use App\Enums\ReviewStatus;
use App\Http\Requests\Backend\Catalog\AddReviewRequest;
use App\Http\Requests\Backend\Catalog\BulkReviewRequest;
use App\Http\Requests\Backend\Catalog\ReviewStatusRequest;
use App\Http\Requests\Backend\Catalog\SaveReviewRequest;
use App\Models\ProductFamily;
use App\Models\ProductReview;
use App\Models\User;
use App\Services\Admin\Catalog\CatalogFilters;
use App\Services\Admin\Catalog\ReviewListing;
use App\Services\Reviews\ProductReviews;
use App\Services\Reviews\ReviewModeration;
use Closure;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Reviews of products, and an empty tab for Google's. All staff read the list; only admins change something (the "moderate-reviews" gate on the routes). */
class ReviewController extends CatalogController
{
    private const TABLE = 'backend.catalog.reviews-list';

    public function __construct(private readonly ReviewListing $listing, private readonly ReviewModeration $moderation) {}

    public function index(Request $request): View|JsonResponse
    {
        $filter = $request->query('suggest');
        if ($request->wantsJson() && in_array($filter, ['product', 'customer'], true)) {
            return response()->json(['html' => view('backend.catalog.partials.filter-choices', [
                'filter' => $filter,
                'choices' => $this->listing->choices($filter, $request->string('term')->toString()),
                'query' => $request->except(['suggest', 'term', 'page', $filter]),
            ])->render()]);
        }

        if (! $request->wantsJson() && $request->query('tab') === 'google') {
            return view('backend.reviews.google');
        }

        $filters = CatalogFilters::fromQuery($request->query(), $this->listing);
        if ($request->wantsJson() && ! $request->boolean('suggest')) {
            return response()->json($this->parts($filters));
        }

        return $this->list($request, $this->listing, self::TABLE, [
            'title' => 'Reviews',
            'intro' => 'Reviews with 3 stars or more show on the website straight away. Lower ones wait for approval.',
            'chosen' => $this->listing->chosen($filters),
            'tabs' => 'backend.reviews.partials.tabs',
            'deletes' => true,
        ] + ($request->user()->can('moderate-reviews') ? ['add' => ['url' => route('admin.reviews.create'), 'label' => 'Add review']] : []));
    }

    /** The list's own query string comes along in the address, so the answer holds the same list after the change. */
    public function status(ReviewStatusRequest $request, ProductReview $review): JsonResponse|RedirectResponse
    {
        $status = $request->status();
        $this->moderation->setStatus($review, $status, (int) $request->validated('seen'), $request->user());
        $message = $status === ReviewStatus::Published ? 'The review shows on the website' : 'The review is off the website';

        return $request->expectsJson()
            ? response()->json(['message' => $message] + $this->parts(CatalogFilters::fromQuery($request->query(), $this->listing)))
            : redirect()->back()->with('status', $message.'.');
    }

    public function create(): View
    {
        return view('backend.reviews.review', ['review' => new ProductReview]);
    }

    /**
     * The products field of a new review, in the form Select2 reads. With product_source=ordered only what the chosen customer
     * ordered and didn't review; without an account, what any customer did.
     */
    public function products(Request $request, ProductReviews $reviews): JsonResponse
    {
        $among = $request->query('product_source') === 'ordered'
            ? $reviews->orderedWithoutReview(AddReviewRequest::accountId($request->string('customer')->toString()))
            : null;

        return $this->options($this->listing->products($request->string('q')->toString(), $among),
            fn (ProductFamily $family) => ['id' => $family->getKey(), 'text' => $family->product_family_name]);
    }

    /** The customer field; AddReviewRequest reads the "account:" values. */
    public function customers(Request $request): JsonResponse
    {
        return $this->options($this->listing->customers($request->string('q')->toString()),
            fn (User $user) => ['id' => AddReviewRequest::ACCOUNT.$user->getKey(), 'text' => implode(' · ', array_unique([$user->fullName(), $user->email]))]);
    }

    public function store(AddReviewRequest $request): JsonResponse|RedirectResponse
    {
        $added = $this->moderation->add($request->account(), $request->customerName(), $request->productIds(), $request->validated(), $request->user());

        return $this->added($request, $added === 1 ? 'Review added.' : 'Review added to '.$added.' products.', route('admin.reviews.index'));
    }

    public function show(ProductReview $review): View
    {
        return view('backend.reviews.review', ['review' => $review->load('family', 'user')]);
    }

    public function update(SaveReviewRequest $request, ProductReview $review): JsonResponse|RedirectResponse
    {
        $data = ['review' => $this->moderation->edit($review, $request->validated(), $request->user())->load('family', 'user')];

        return $this->saved($request, 'Review saved', [
            'head' => view('backend.reviews.partials.head', $data)->render(),
            'about' => view('backend.reviews.partials.about', $data)->render(),
            'seen' => view('backend.reviews.partials.seen', $data)->render(),
        ], route('admin.reviews.show', $review));
    }

    public function destroy(Request $request, ProductReview $review): RedirectResponse
    {
        $this->moderation->delete([$review->getKey()], $request->user());

        return redirect()->route('admin.reviews.index')->with('status', 'Review deleted.');
    }

    /** The ticked reviews. As with status(), the answer holds the same list after the change. */
    public function bulk(BulkReviewRequest $request): JsonResponse|RedirectResponse
    {
        $reviews = $request->reviews();
        $action = $request->validated('bulk_action');
        $result = $action === 'delete'
            ? ['done' => $this->moderation->delete(array_keys($reviews), $request->user()), 'changed' => 0]
            : $this->moderation->setStatuses($reviews, $action === 'enable' ? ReviewStatus::Published : ReviewStatus::Hidden, $request->user());

        $message = $result['done'].' '.Str::plural('review', $result['done']).' '.$action.'d';
        $details = $result['changed'] > 0 ? [$result['changed'].' not enabled, because the customer changed the words in the meantime. Read them again first.'] : [];

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'details' => $details, 'failed' => $details !== []] + $this->parts(CatalogFilters::fromQuery($request->query(), $this->listing)))
            : redirect()->back()->with('status', implode(' ', [$message.'.', ...$details]));
    }

    private function options(Paginator $page, Closure $option): JsonResponse
    {
        return response()->json(['results' => $page->map($option)->all(), 'pagination' => ['more' => $page->hasMorePages()]]);
    }

    /** @return array{list: string, chips: string, waiting: int} */
    private function parts(CatalogFilters $filters): array
    {
        return [
            'list' => view(self::TABLE, ['rows' => $this->listing->paginate($filters)])->render(),
            'chips' => view('backend.catalog.partials.filter-chips', ['listing' => $this->listing, 'chosen' => $this->listing->chosen($filters)])->render(),
            'waiting' => $this->moderation->waiting(),
        ];
    }
}
