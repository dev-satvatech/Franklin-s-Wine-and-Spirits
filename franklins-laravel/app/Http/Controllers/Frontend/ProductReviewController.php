<?php

namespace App\Http\Controllers\Frontend;

use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\Product\ReviewRequest;
use App\Models\ProductFamily;
use App\Models\ProductReview;
use App\Services\Catalog\ProductPage;
use App\Services\Reviews\ProductReviews;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Reviews of one product. product.js gets the reviews section as HTML; without JavaScript every action redirects. */
class ProductReviewController extends Controller
{
    public function __construct(
        private readonly ProductReviews $reviews,
        private readonly ProductPage $products,
    ) {}

    /** The next five reviews, for "Load More". */
    public function index(Request $request, string $slug): JsonResponse|RedirectResponse
    {
        $page = $request->integer('page', 1);

        if (! $request->expectsJson()) {
            return redirect()->to(route('product.show', ['slug' => $slug, 'reviews' => $page]).'#reviews');
        }

        $data = $this->reviews->page($this->family($slug), $request->user(), $page);

        return response()->json([
            'html' => view('frontend.products.partials.review-items', $data)->render(),
            'page' => $data['page'],
            'more' => $data['more'],
        ]);
    }

    /** "Write a Review" for signed-out visitors: the route needs sign-in, so they come back here afterwards. */
    public function create(string $slug): RedirectResponse
    {
        return redirect()->to($this->formUrl($slug));
    }

    public function store(ReviewRequest $request, string $slug): JsonResponse|RedirectResponse
    {
        $family = $this->family($slug);

        try {
            $review = $this->reviews->add($request->user(), $family, $request->reviewData());
        } catch (ValidationException $e) {
            throw $e->redirectTo($this->formUrl($slug));
        }

        return $this->saved($request, $family, $review, 'Thanks, your review is posted.');
    }

    public function update(ReviewRequest $request, string $slug): JsonResponse|RedirectResponse
    {
        $family = $this->family($slug);
        $review = $this->reviews->update($request->user(), $family, $request->reviewData());

        return $this->saved($request, $family, $review, 'Your review is updated.');
    }

    private function family(string $slug): ProductFamily
    {
        return $this->products->find($slug) ?? abort(404);
    }

    private function formUrl(string $slug): string
    {
        return route('product.show', ['slug' => $slug, 'review' => 1]).'#write-review';
    }

    private function saved(Request $request, ProductFamily $family, ProductReview $review, string $message): JsonResponse|RedirectResponse
    {
        if ($review->product_review_status === ReviewStatus::Pending) {
            $message = 'Thanks, your review is saved. It will show here once our team has approved it.';
        }

        return $request->expectsJson()
            ? $this->section($request, $family, $message)
            : redirect()->to(route('product.show', $family->product_family_slug).'#reviews')->with('status', $message);
    }

    private function section(Request $request, ProductFamily $family, string $message): JsonResponse
    {
        $data = $this->reviews->section($family, $request->user());

        return response()->json([
            'message' => $message,
            'html' => view('frontend.products.partials.reviews', $data)->render(),
            'rating' => view('frontend.products.partials.rating-link', $data)->render(),
        ]);
    }
}
