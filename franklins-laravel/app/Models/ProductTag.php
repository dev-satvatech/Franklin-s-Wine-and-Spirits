<?php

namespace App\Models;

use App\Contracts\OwnsImages;
use App\Enums\MediaUsage;
use App\Models\Concerns\HasImages;
use App\Services\Media\ImageSlot;
use App\Support\SvgIcon;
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
    'product_tag_key',
    'product_tag_icon',
    'product_tag_bg_color',
    'product_tag_text_color',
    'product_tag_is_active',
])]
class ProductTag extends Model implements OwnsImages
{
    /** @use HasFactory<ProductTagFactory> */
    use HasFactory, HasImages;

    protected $primaryKey = 'product_tag_id';

    const CREATED_AT = 'product_tag_created_at';

    const UPDATED_AT = 'product_tag_updated_at';

    /** Allowed colour formats: #rgb, #rrggbb(aa), rgb()/rgba()/hsl()/hsla() with numbers, or a plain colour name. */
    public const COLOUR_PATTERN = '/^(#[0-9a-fA-F]{3,8}|(rgb|rgba|hsl|hsla)\([0-9.,%\s]+\)|[a-zA-Z]{3,30})$/';

    public static function imageSlots(): array
    {
        return [
            new ImageSlot('icon', 'Icon image', MediaUsage::Tag, ['thumb'], minWidth: 16, minHeight: 16, hint: 'A small picture in front of the tag’s name in the Admin Panel. Best square, 64 × 64 px.'),
        ];
    }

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
        static::creating(function (ProductTag $tag) {
            // The key stays when the slug is edited. A later tag may get a slug that was once another's.
            if (blank($tag->product_tag_key)) {
                $key = $tag->product_tag_slug;
                for ($i = 2; self::query()->where('product_tag_key', $key)->exists(); $i++) {
                    $key = $tag->product_tag_slug.'-'.$i;
                }
                $tag->product_tag_key = $key;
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

    /** Whether a tab or collection of the website is made of this tag (config/shop.php). */
    public function isBuiltIn(): bool
    {
        return in_array($this->product_tag_key, array_column(config('shop.collections'), 'tag'), true);
    }

    /** The icon as SVG code that is safe to print as it is, or null without one. Its size and colour come from the page. */
    public function iconSvg(): ?string
    {
        return SvgIcon::clean($this->product_tag_icon);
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
