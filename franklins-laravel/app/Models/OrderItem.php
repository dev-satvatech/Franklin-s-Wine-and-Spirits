<?php

namespace App\Models;

use Database\Factories\OrderItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Snapshot of one order line; never changes when the product changes. Department, category and brand are the ones it was sold
 * under, for the reports.
 */
#[Fillable([
    'order_id',
    'pos_item_id',
    'product_item_id',
    'department_id',
    'category_id',
    'brand_id',
    'order_item_bottlepos_id',
    'order_item_gtin',
    'order_item_name',
    'order_item_size_label',
    'order_item_unit_price',
    'order_item_regular_price',
    'order_item_quantity',
    'order_item_line_total',
    'order_item_discount_amount',
    'order_item_tax_rate',
    'order_item_tax_amount',
])]
class OrderItem extends Model
{
    /** @use HasFactory<OrderItemFactory> */
    use HasFactory;

    protected $primaryKey = 'order_item_id';

    const CREATED_AT = 'order_item_created_at';

    const UPDATED_AT = 'order_item_updated_at';

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'order_item_unit_price' => 'decimal:2',
            'order_item_regular_price' => 'decimal:2',
            'order_item_quantity' => 'integer',
            'order_item_line_total' => 'decimal:2',
            'order_item_discount_amount' => 'decimal:2',
            'order_item_tax_rate' => 'decimal:4',
            'order_item_tax_amount' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id', 'order_id');
    }

    /** @return BelongsTo<PosItem, $this> */
    public function posItem(): BelongsTo
    {
        return $this->belongsTo(PosItem::class, 'pos_item_id', 'pos_item_id');
    }

    /** @return BelongsTo<ProductItem, $this> */
    public function productItem(): BelongsTo
    {
        return $this->belongsTo(ProductItem::class, 'product_item_id', 'product_item_id');
    }

    /** The one it was sold under. @return BelongsTo<Department, $this> */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id', 'department_id');
    }

    /** @return BelongsTo<Category, $this> the category it was sold under */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id', 'category_id');
    }

    /** @return BelongsToMany<Delivery, $this> */
    public function deliveries(): BelongsToMany
    {
        return $this->belongsToMany(Delivery::class, 'delivery_items', 'order_item_id', 'delivery_id', 'order_item_id', 'delivery_id')
            ->withPivot('delivery_item_quantity')
            ->withTimestamps('delivery_item_created_at', 'delivery_item_updated_at');
    }
}
