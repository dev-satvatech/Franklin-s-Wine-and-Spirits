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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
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
     * Everything the reviews section shows (resources/views/frontend/products/partials/reviews.blade.php). Page 2 shows
     * the ten latest reviews, page 3 fifteen, and so on: that is "Load More" without JavaScript.
     *
     * @return array<string, mixed>
     */
    public function section(ProductFamily $family, ?User $user, int $page = 1): array
    {
        $counts = $family->reviews()->published()->selectRaw('product_review_rating as stars, COUNT(*) as total')
            ->groupBy('product_review_rating')->pluck('total', 'stars');
        $count = (int) $counts->sum();
        $sum = $counts->map(fn ($total, $stars) => $total * $stars)->sum();

        $page = $this->existingPage($page, $count);

        $own = $user ? $this->own($user, $family) : null;

        return [
            'slug' => $family->product_family_slug,
            'productName' => $family->product_family_name,
            'rating' => Rating::from($count, $count > 0 ? $sum / $count : null),
            'breakdown' => collect([5, 4, 3, 2, 1])->mapWithKeys(fn (int $stars) => [$stars => (int) ($counts[$stars] ?? 0)])->all(),
            'reviews' => $this->present($this->latest($family)->limit($page * self::PER_PAGE), $user),
            'more' => $this->hasMore($page, $count),
            'page' => $page,
            'own' => $own,
            'waiting' => $own?->product_review_status === ReviewStatus::Pending,
            // sign-in: signed out, or the email isn't confirmed yet; none: no permission; not-bought; write; edit.
            'access' => match (true) {
                $user === null || ! $user->hasVerifiedEmail() => 'sign-in',
                ! $user->can('account.reviews') => 'none',
                $own !== null => 'edit',
                $this->hasBought($user, $family) => 'write',
                default => 'not-bought',
            },
        ];
    }

    /**
     * The five reviews of one page only, for "Load More" with JavaScript.
     *
     * @return array{reviews: Collection<int, array<string, mixed>>, page: int, more: bool}
     */
    public function page(ProductFamily $family, ?User $user, int $page): array
    {
        $count = $family->reviews()->published()->count();
        $page = $this->existingPage($page, $count);

        return [
            'reviews' => $this->present($this->latest($family)->forPage($page, self::PER_PAGE), $user),
            'page' => $page,
            'more' => $this->hasMore($page, $count),
        ];
    }

    public function hasBought(User $user, ProductFamily $family): bool
    {
        return OrderItem::query()
            ->whereHas('order', fn ($order) => $order->where('user_id', $user->getKey())->where('order_status', '!=', OrderStatus::Cancelled->value))
            ->whereHas('productItem', fn ($item) => $item->where('product_family_id', $family->getKey()))
            ->exists();
    }

    /**
     * The IDs of products a customer has ordered and not reviewed, as a query. Without a customer: those of every account.
     *
     * @return Builder<OrderItem>
     */
    public function orderedWithoutReview(?int $userId): Builder
    {
        return OrderItem::query()
            ->join('orders', 'orders.order_id', '=', 'order_items.order_id')
            ->join('product_items', 'product_items.product_item_id', '=', 'order_items.product_item_id')
            ->leftJoin('product_reviews', fn (JoinClause $join) => $join->on('product_reviews.user_id', '=', 'orders.user_id')
                ->on('product_reviews.product_family_id', '=', 'product_items.product_family_id'))
            ->where('orders.order_status', '!=', OrderStatus::Cancelled->value)
            ->when($userId, fn (Builder $q) => $q->where('orders.user_id', $userId), fn (Builder $q) => $q->whereNotNull('orders.user_id'))
            ->whereNull('product_reviews.product_review_id')
            ->select('product_items.product_family_id');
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
                $review->product_review_is_verified = true;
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
            if ($review->isDirty()) {
                $review->product_review_edited_by_staff = false;
            }
            if ($review->isDirty() && $review->product_review_status !== ReviewStatus::Hidden) {
                $review->product_review_status = $this->statusFor($review);
            }
            $review->save();

            return $review;
        });
    }

    /** A page past the end (an old link, say) becomes the last page. */
    private function existingPage(int $page, int $count): int
    {
        return min(max(1, $page), max(1, (int) ceil($count / self::PER_PAGE)));
    }

    private function hasMore(int $page, int $count): bool
    {
        return $count > $page * self::PER_PAGE;
    }

    /** @return Builder<ProductReview> */
    private function latest(ProductFamily $family): Builder
    {
        return $family->reviews()->published()->with('user')
            ->orderByDesc('product_review_created_at')->orderByDesc('product_review_id')->getQuery();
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

    /**
     * @param  Builder<ProductReview>  $query
     * @return Collection<int, array<string, mixed>>
     */
    private function present(Builder $query, ?User $viewer): Collection
    {
        return $query->get()->toBase()->map(fn (ProductReview $review) => $this->row($review, $viewer));
    }

    /** @return array{id: int, name: string, verified: bool, stars: int, comment: string|null, date: string, iso: string, edited: bool, editedByStore: bool, own: bool} */
    private function row(ProductReview $review, ?User $viewer): array
    {
        $created = $review->product_review_created_at->timezone(StoreSettings::timezone());

        return [
            'id' => $review->product_review_id,
            'name' => $review->publicName(),
            'verified' => $review->product_review_is_verified,
            'stars' => $review->product_review_rating,
            'comment' => $review->product_review_comment,
            'date' => $created->format('F j, Y'),
            'iso' => $created->toDateString(),
            'edited' => $review->product_review_updated_at->gt($review->product_review_created_at),
            'editedByStore' => $review->product_review_edited_by_staff,
            'own' => $viewer !== null && $review->user_id === $viewer->getKey(),
        ];
    }

    private function refused(string $message): ValidationException
    {
        return ValidationException::withMessages(['rating' => $message])->errorBag('review');
    }
}
