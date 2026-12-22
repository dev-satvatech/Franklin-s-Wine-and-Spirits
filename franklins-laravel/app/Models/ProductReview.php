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
 * A customer's rating and comment on a product they bought. The status is never taken from a form.
 */
#[Fillable([
    'product_family_id',
    'user_id',
    'product_review_rating',
    'product_review_comment',
])]
class ProductReview extends Model
{
    /** @use HasFactory<ProductReviewFactory> */
    use HasFactory;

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
        ];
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
