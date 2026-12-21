<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One product item a customer saved for later.
 */
#[Fillable([
    'user_id',
    'product_item_id',
    'wishlist_url_params',
])]
class Wishlist extends Model
{
    protected $primaryKey = 'wishlist_id';

    const CREATED_AT = 'wishlist_created_at';

    const UPDATED_AT = 'wishlist_updated_at';

    /**
     * wishlist_url_params is stored as JSON text (a TEXT column, so key order is kept exactly) and keeps its type: an array such as ['size' => '750ml']
     * comes back as that array, and a string such as "size=750ml&gift=1" comes back as the string.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'wishlist_url_params' => 'json',
        ];
    }

    /** The saved parameters as a query string without the leading "?", e.g. "size=750ml&gift=1". */
    public function urlQuery(): string
    {
        $params = $this->wishlist_url_params;

        if (is_array($params)) {
            return http_build_query($params);
        }

        return is_string($params) ? ltrim($params, '?') : '';
    }

    /** The saved parameters as an array, whichever form they were stored in. */
    public function urlParams(): array
    {
        parse_str($this->urlQuery(), $params);

        return $params;
    }

    /** Rebuild a link: urlWith(route('product.show', $slug)) adds the saved parameters. */
    public function urlWith(string $baseUrl): string
    {
        $query = $this->urlQuery();

        return $query === '' ? $baseUrl : $baseUrl.(str_contains($baseUrl, '?') ? '&' : '?').$query;
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /** @return BelongsTo<ProductItem, $this> */
    public function productItem(): BelongsTo
    {
        return $this->belongsTo(ProductItem::class, 'product_item_id', 'product_item_id');
    }
}
