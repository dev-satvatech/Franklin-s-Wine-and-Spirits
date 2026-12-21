<?php

namespace App\Models;

use Database\Factories\ProductTagFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

/**
 * A product tag shown as a small badge on product cards and pages.
 * Inactive tags keep their product links but are not shown on the site.
 */
#[Fillable([
    'product_tag_name',
    'product_tag_slug',
    'product_tag_icon',
    'product_tag_bg_color',
    'product_tag_text_color',
    'product_tag_is_active',
])]
class ProductTag extends Model
{
    /** @use HasFactory<ProductTagFactory> */
    use HasFactory;

    protected $primaryKey = 'product_tag_id';

    const CREATED_AT = 'product_tag_created_at';

    const UPDATED_AT = 'product_tag_updated_at';

    /** Allowed colour formats: #rgb, #rrggbb(aa), rgb()/rgba()/hsl()/hsla() with numbers, or a plain colour name. */
    private const COLOUR_PATTERN = '/^(#[0-9a-fA-F]{3,8}|(rgb|rgba|hsl|hsla)\([0-9.,%\s]+\)|[a-zA-Z]{3,30})$/';

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'product_tag_is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Fill the slug from the name when it is left empty.
        static::saving(function (ProductTag $tag) {
            if (blank($tag->product_tag_slug)) {
                $tag->product_tag_slug = Str::slug($tag->product_tag_name);
            }
        });
    }

    /** @return BelongsToMany<ProductItem, $this> */
    public function productItems(): BelongsToMany
    {
        return $this->belongsToMany(ProductItem::class, 'product_tag_map', 'product_tag_id', 'product_item_id', 'product_tag_id', 'product_item_id')
            ->withTimestamps('product_tag_map_created_at', 'product_tag_map_updated_at');
    }

    /** Only tags that may be shown on the site: ProductTag::active()->get(). */
    public function scopeActive(Builder $query): void
    {
        $query->where('product_tag_is_active', true);
    }

    /**
     * Inline CSS for the badge, e.g. "background-color: #7a1f2b; color: #ffffff".
     * Colours that don't look like a CSS colour are left out, so a bad value can't inject CSS.
     */
    public function badgeStyle(): string
    {
        $rules = [];

        if ($this->isSafeColour($this->product_tag_bg_color)) {
            $rules[] = 'background-color: '.$this->product_tag_bg_color;
        }

        if ($this->isSafeColour($this->product_tag_text_color)) {
            $rules[] = 'color: '.$this->product_tag_text_color;
        }

        return implode('; ', $rules);
    }

    private function isSafeColour(?string $colour): bool
    {
        return $colour !== null && preg_match(self::COLOUR_PATTERN, trim($colour)) === 1;
    }
}
