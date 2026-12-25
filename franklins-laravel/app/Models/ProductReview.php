<?php

namespace App\Models;

use App\Enums\ReviewStatus;
use Database\Factories\ProductReviewFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A customer's rating and comment on a product. Customers write them after buying it; reviews customers gave the store are
 * added by admins and have a name instead of an account. The status is never taken from a customer's form.
 */
#[Fillable([
    'product_family_id',
    'user_id',
    'product_review_author',
    'product_review_rating',
    'product_review_comment',
])]
class ProductReview extends Model
{
    /** @use HasFactory<ProductReviewFactory> */
    use HasFactory;

    /** Characters of a comment, for customers and staff. */
    public const MAX_COMMENT = 2000;

    protected $primaryKey = 'product_review_id';

    const CREATED_AT = 'product_review_created_at';

    const UPDATED_AT = 'product_review_updated_at';

    protected $attributes = [
        'product_review_status' => 'published',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'product_review_rating' => 'integer',
            'product_review_status' => ReviewStatus::class,
            'product_review_edited_by_staff' => 'boolean',
        ];
    }

    /** The whole name, for staff. */
    public function authorName(): string
    {
        return $this->user?->fullName() ?? (string) $this->product_review_author;
    }

    /** First name and last initial only: reviews are public. */
    public function publicName(): string
    {
        [$first, $last] = $this->user
            ? [$this->user->user_first_name, (string) $this->user->user_last_name]
            : (preg_match('/^(.+)\s+(\S+)$/u', trim((string) $this->product_review_author), $names) ? [$names[1], $names[2]] : [$this->product_review_author, '']);
        $initial = mb_strtoupper(mb_substr($last, 0, 1));

        return trim($first.' '.($initial !== '' ? $initial.'.' : ''));
    }

    /** Written from an account, which needs an order with the product. Reviews added by staff have no order behind them. */
    public function isVerified(): bool
    {
        return $this->user_id !== null;
    }

    /** @param  Builder<ProductReview>  $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('product_review_status', ReviewStatus::Published->value);
    }

    /** @return BelongsTo<ProductFamily, $this> */
    public function family(): BelongsTo
    {
        return $this->belongsTo(ProductFamily::class, 'product_family_id', 'product_family_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
