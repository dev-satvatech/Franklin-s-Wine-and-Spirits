<?php

namespace App\Http\Controllers\Backend;

use App\Enums\ReviewStatus;
use App\Http\Requests\Backend\Catalog\ReviewStatusRequest;
use App\Models\ProductReview;
use App\Services\Admin\Catalog\CatalogFilters;
use App\Services\Admin\Catalog\ReviewListing;
use App\Services\Reviews\ReviewModeration;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Customer reviews: the ones written on the website, and an empty tab for Google's. All staff read them; only admins approve and disable (the "moderate-reviews" gate on the route). */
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
        ]);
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
