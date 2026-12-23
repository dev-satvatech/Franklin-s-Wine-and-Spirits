<?php

namespace App\Services\Reviews;

use App\Enums\OrderStatus;
use App\Enums\ReviewStatus;
use App\Models\OrderItem;
use App\Models\ProductFamily;
use App\Models\ProductReview;
use App\Models\User;
use App\Services\Settings\StoreSettings;
use App\Support\Rating;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Reviews on product pages. A customer can review a product once, after buying any of its sizes in an order that isn't
 * cancelled (orders stay "received" until staff screens exist, so "completed" can't be asked for yet), and can edit
 * their review afterwards.
 */
class ProductReviews
{
    public const PER_PAGE = 5;

    /** Reviews with fewer stars wait for an admin before shoppers see them (owner request 2026-12-23). */
    public const SHOWN_FROM = 3;

    /**
     * Everything the reviews section shows (resources/views/frontend/products/partials/reviews.blade.php).
     *
     * @return array<string, mixed>
     */
    public function section(ProductFamily $family, ?User $user, int $page = 1): array
    {
        $published = fn () => $family->reviews()->published();
        $counts = $published()->selectRaw('product_review_rating as stars, COUNT(*) as total')
            ->groupBy('product_review_rating')->pluck('total', 'stars');
        $count = (int) $counts->sum();
        $sum = $counts->map(fn ($total, $stars) => $total * $stars)->sum();

        // A page past the end (an old link, say) shows the last page.
        $page = min(max(1, $page), max(1, (int) ceil($count / self::PER_PAGE)));
        $reviews = $published()->with('user')
            ->orderByDesc('product_review_created_at')->orderByDesc('product_review_id')
            ->paginate(self::PER_PAGE, page: $page)
            ->through(fn (ProductReview $review) => $this->present($review, $user));

        $own = $user ? $this->own($user, $family) : null;

        return [
            'slug' => $family->product_family_slug,
            'productName' => $family->product_family_name,
            'rating' => Rating::from($count, $count > 0 ? $sum / $count : null),
            'breakdown' => collect([5, 4, 3, 2, 1])->mapWithKeys(fn (int $stars) => [$stars => (int) ($counts[$stars] ?? 0)])->all(),
            'reviews' => $reviews,
            'own' => $own,
            'waiting' => $own?->product_review_status === ReviewStatus::Pending,
            // sign-in: signed out, or the email isn't confirmed yet; not-bought; write; edit.
            'access' => match (true) {
                $user === null || ! $user->hasVerifiedEmail() => 'sign-in',
                $own !== null => 'edit',
                $this->hasBought($user, $family) => 'write',
                default => 'not-bought',
            },
        ];
    }

    public function hasBought(User $user, ProductFamily $family): bool
    {
        return OrderItem::query()
            ->whereHas('order', fn ($order) => $order->where('user_id', $user->getKey())->where('order_status', '!=', OrderStatus::Cancelled->value))
            ->whereHas('productItem', fn ($item) => $item->where('product_family_id', $family->getKey()))
            ->exists();
    }

    /** @param  array{rating: int, comment: string|null}  $data */
    public function add(User $user, ProductFamily $family, array $data): ProductReview
    {
        if (! $this->hasBought($user, $family)) {
            throw $this->refused('You can review a product after you have ordered it.');
        }

        try {
            // The unique key decides, so two requests at once can't both save. Its own savepoint keeps the connection usable.
            return DB::transaction(function () use ($user, $family, $data) {
                $review = $family->reviews()->make(['user_id' => $user->getKey()] + $this->columns($data));
                $review->product_review_status = $this->statusFor($review);
                $review->save();

                return $review;
            });
        } catch (UniqueConstraintViolationException) {
            throw $this->refused('You have already reviewed this product. Reload the page to edit your review.');
        }
    }

    /**
     * Change the customer's own review; a 404 when they have none. A hidden review stays hidden. An approved review with
     * few stars waits for approval again, because its words are new.
     *
     * @param  array{rating: int, comment: string|null}  $data
     */
    public function update(User $user, ProductFamily $family, array $data): ProductReview
    {
        return DB::transaction(function () use ($user, $family, $data) {
            // Locked, so an admin who disables it at the same moment is not overruled.
            $review = $family->reviews()->where('user_id', $user->getKey())->lockForUpdate()->first() ?? abort(404);
            $review->fill($this->columns($data));
            if ($review->isDirty() && $review->product_review_status !== ReviewStatus::Hidden) {
                $review->product_review_status = $this->statusFor($review);
            }
            $review->save();

            return $review;
        });
    }

    private function statusFor(ProductReview $review): ReviewStatus
    {
        return $review->product_review_rating < self::SHOWN_FROM ? ReviewStatus::Pending : ReviewStatus::Published;
    }

    private function own(User $user, ProductFamily $family): ?ProductReview
    {
        return $family->reviews()->where('user_id', $user->getKey())->first();
    }

    /** @return array<string, mixed> */
    private function columns(array $data): array
    {
        return ['product_review_rating' => $data['rating'], 'product_review_comment' => $data['comment']];
    }

    /** @return array{name: string, stars: int, comment: string|null, date: string, iso: string, edited: bool, own: bool} */
    private function present(ProductReview $review, ?User $viewer): array
    {
        $created = $review->product_review_created_at->timezone(StoreSettings::timezone());
        $initial = mb_strtoupper(mb_substr((string) $review->user->user_last_name, 0, 1));

        return [
            // First name and last initial only: reviews are public.
            'name' => trim($review->user->user_first_name.' '.($initial !== '' ? $initial.'.' : '')),
            'stars' => $review->product_review_rating,
            'comment' => $review->product_review_comment,
            'date' => $created->format('F j, Y'),
            'iso' => $created->toDateString(),
            'edited' => $review->product_review_updated_at->gt($review->product_review_created_at),
            'own' => $viewer !== null && $review->user_id === $viewer->getKey(),
        ];
    }

    private function refused(string $message): ValidationException
    {
        return ValidationException::withMessages(['rating' => $message])->errorBag('review');
    }
}
