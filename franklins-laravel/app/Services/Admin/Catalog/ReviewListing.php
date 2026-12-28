<?php

namespace App\Services\Admin\Catalog;

use App\Enums\ProductStatus;
use App\Enums\ReviewStatus;
use App\Models\OrderItem;
use App\Models\ProductFamily;
use App\Models\ProductReview;
use App\Models\User;
use App\Services\Reviews\ProductReviews;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/** @extends CatalogListing<ProductReview> */
class ReviewListing extends CatalogListing
{
    /** Longer reviews are cut, with Read more for the rest. */
    private const PREVIEW = 90;

    private const LOW = 'low';

    public function noun(): string
    {
        return 'review';
    }

    public function placeholder(): string
    {
        return 'Words in the review, product or customer';
    }

    public function route(): string
    {
        return 'admin.reviews.index';
    }

    public function dateLabel(): string
    {
        return 'Written';
    }

    public function sorts(): array
    {
        return ['' => 'Sort: Newest first', 'oldest' => 'Sort: Oldest first', 'rating' => 'Sort: Lowest rating first', 'rating_desc' => 'Sort: Highest rating first'];
    }

    protected function defineFilters(): array
    {
        return [
            'status' => CatalogFilter::select('Status', 'All statuses', ReviewStatus::choices()),
            'rating' => CatalogFilter::select('Rating', 'All ratings', [
                5 => '5 stars', 4 => '4 stars', 3 => '3 stars', 2 => '2 stars', 1 => '1 star', self::LOW => 'Below '.ProductReviews::SHOWN_FROM.' stars',
            ]),
            'product' => CatalogFilter::id('Product'),
            'customer' => CatalogFilter::id('Customer'),
        ];
    }

    protected function query(): Builder
    {
        return ProductReview::query();
    }

    protected function narrow(Builder $query, CatalogFilters $filters): void
    {
        $rating = $filters->get('rating');

        $query->when($filters->get('status'), fn (Builder $q, $status) => $q->where('product_review_status', $status))
            ->when($rating === self::LOW, fn (Builder $q) => $q->where('product_review_rating', '<', ProductReviews::SHOWN_FROM))
            ->when($rating !== '' && $rating !== self::LOW, fn (Builder $q) => $q->where('product_review_rating', $rating))
            ->when($filters->get('product'), fn (Builder $q, $id) => $q->where('product_family_id', $id))
            ->when($filters->get('customer'), fn (Builder $q, $id) => $q->where('user_id', $id));
    }

    protected function order(Builder $query, string $sort): void
    {
        match ($sort) {
            'oldest' => $query->orderBy('product_review_created_at')->orderBy('product_review_id'),
            'rating' => $query->orderBy('product_review_rating')->orderByDesc('product_review_created_at'),
            'rating_desc' => $query->orderByDesc('product_review_rating')->orderByDesc('product_review_created_at'),
            default => $query->orderByDesc('product_review_created_at'),
        };
        $query->orderByDesc('product_review_id');
    }

    protected function search(Builder $query, string $search): void
    {
        $query->where(fn (Builder $q) => $this->words($q, $search, ['product_review_comment', 'product_review_author']))
            ->orWhereHas('family', fn (Builder $q) => $this->words($q, $search, ['product_family_name']))
            ->orWhereHas('user', fn (Builder $q) => $this->words($q, $search, ['user_first_name', 'user_last_name', 'email']));
    }

    protected function load(Builder $query): void
    {
        $query->with($this->suggestionRelations());
    }

    protected function suggestionRelations(): array
    {
        return ['family', 'user.roles', 'user.permissions'];
    }

    /** @param  ProductReview  $model */
    protected function row(Model $model): array
    {
        $comment = trim((string) $model->product_review_comment);

        return [
            'id' => $model->getKey(),
            'rating' => $model->product_review_rating,
            'comment' => $comment,
            'preview' => mb_strlen($comment) > self::PREVIEW ? Str::limit($comment, self::PREVIEW, '…', preserveWords: true) : null,
            'product' => $model->family->product_family_name,
            'productUrl' => route('admin.products.show', $model->product_family_id),
            'url' => route('admin.reviews.show', $model),
            'customer' => $model->authorName(),
            'email' => $model->user?->email,
            'customerUrl' => $model->user === null || $model->user->isStaff() || Gate::denies('customers.view') ? null : route('admin.customers.show', $model->user_id),
            'addedByStaff' => $model->product_review_added_by_staff,
            'state' => $model->product_review_status,
            'edited' => match (true) {
                $model->product_review_edited_by_staff => 'Edited by staff',
                $model->product_review_updated_at?->gt($model->product_review_created_at) ?? false => 'Edited by the customer',
                default => null,
            },
            'seen' => $model->product_review_updated_at?->getTimestamp(),
            'written' => $this->date($model->product_review_created_at),
        ];
    }

    /** Opens the list with this customer's review of the product. @param  ProductReview  $model */
    protected function suggestion(Model $model): array
    {
        return [
            'url' => route('admin.reviews.index', ['product' => $model->product_family_id] + ($model->user_id ? ['customer' => $model->user_id] : ['q' => $model->product_review_author])),
            'title' => $model->product_review_rating.'★ '.$model->family->product_family_name,
            'note' => implode(' · ', array_filter([$model->authorName(), Str::limit((string) $model->product_review_comment, 60)])),
            'status' => $model->product_review_status->label(),
            'css' => $model->product_review_status->css(),
        ];
    }

    /** Products or customers with a review, for the two search boxes that set a filter. @return Collection<int, array{id: int, title: string, note: string}> */
    public function choices(string $filter, string $search): Collection
    {
        $search = trim($search);
        if (mb_strlen($search) < self::SUGGEST_FROM) {
            return collect();
        }

        if ($filter === 'product') {
            return ProductFamily::query()->whereHas('reviews')->withCount('reviews')
                ->where(fn (Builder $q) => $this->words($q, $search, ['product_family_name']))
                ->orderBy('product_family_name')->limit(self::SUGGESTIONS)->get()->toBase()
                ->map(fn (ProductFamily $family) => ['id' => $family->getKey(), 'title' => $family->product_family_name, 'note' => $this->count($family->reviews_count)]);
        }

        return User::query()->whereHas('reviews')->withCount('reviews')
            ->where(fn (Builder $q) => $this->words($q, $search, ['user_first_name', 'user_last_name', 'email']))
            ->orderBy('user_first_name')->orderBy('user_last_name')->orderBy('id')->limit(self::SUGGESTIONS)->get()->toBase()
            ->map(fn (User $user) => ['id' => $user->getKey(), 'title' => $user->fullName(), 'note' => $user->email.' · '.$this->count($user->reviews_count)]);
    }

    /**
     * Products on the website for the form of a new review (Select2).
     *
     * @param  Builder<OrderItem>|null  $among  only these, a query of product IDs
     */
    public function products(string $search, ?Builder $among = null): Paginator
    {
        return ProductFamily::query()->where('product_family_status', ProductStatus::Published)
            ->when($among, fn (Builder $q) => $q->whereIn('product_family_id', $among))
            ->where(fn (Builder $q) => $this->words($q, $search, ['product_family_name']))
            ->orderBy('product_family_name')->orderBy('product_family_id')
            ->simplePaginate(20, ['product_family_id', 'product_family_name']);
    }

    /** Customers with an account for the form of a new review (Select2). */
    public function customers(string $search): Paginator
    {
        return User::query()->notStaff()
            ->where(fn (Builder $q) => $this->words($q, $search, ['user_first_name', 'user_last_name', 'email']))
            ->orderBy('user_first_name')->orderBy('user_last_name')->orderBy('id')
            ->simplePaginate(20, ['id', 'user_first_name', 'user_last_name', 'email']);
    }

    /** @return array<string, string> the names of the product and customer that are filtered on, by filter */
    public function chosen(CatalogFilters $filters): array
    {
        $product = $filters->get('product');
        $customer = $filters->get('customer');

        return array_filter([
            'product' => $product === '' ? null : 'Product: '.(ProductFamily::query()->whereKey($product)->value('product_family_name') ?? 'not found'),
            'customer' => $customer === '' ? null : 'Customer: '.(User::query()->find($customer)?->fullName() ?? 'not found'),
        ]);
    }

    private function count(int $reviews): string
    {
        return $reviews.' '.Str::plural('review', $reviews);
    }
}
