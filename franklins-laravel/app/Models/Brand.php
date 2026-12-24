<?php

namespace App\Models;

use App\Contracts\OwnsImages;
use App\Enums\MediaUsage;
use App\Models\Concerns\HasImages;
use App\Services\Media\ImageSlot;
use Database\Factories\BrandFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A brand (PIM-owned). An inactive one has no page on the website; its products stay for sale.
 */
#[Fillable([
    'brand_name',
    'brand_slug',
    'brand_is_active',
    'brand_since',
    'brand_website',
    'brand_short_description',
    'brand_description',
    'brand_logo_img',
    'brand_banner_img',
    'brand_license',
    'brand_meta_title',
    'brand_meta_description',
    'brand_og_image',
    'brand_canonical_url',
])]
class Brand extends Model implements OwnsImages
{
    /** @use HasFactory<BrandFactory> */
    use HasFactory, HasImages;

    protected $primaryKey = 'brand_id';

    const CREATED_AT = 'brand_created_at';

    const UPDATED_AT = 'brand_updated_at';

    public static function imageSlots(): array
    {
        return [
            new ImageSlot('logo', 'Logo', MediaUsage::Brand, ['thumb', 'card'], column: 'brand_logo_img', hint: 'Shown under “Shop by brand” on the home page. Without one, the name shows.'),
            new ImageSlot('banner', 'Banner', MediaUsage::Brand, ['banner', 'large'], column: 'brand_banner_img', minWidth: 800, minHeight: 200, hint: 'Kept for later. The website doesn’t show it yet.'),
            new ImageSlot('og_image', 'Sharing image', MediaUsage::Brand, ['share', 'thumb'], column: 'brand_og_image', minWidth: 600, minHeight: 315, hint: 'Kept for later. The website doesn’t use it yet.'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'brand_since' => 'integer',
            'brand_is_active' => 'boolean',
        ];
    }

    /** Only brands with a page on the website. @param  Builder<Brand>  $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('brand_is_active', true);
    }

    /** @return HasMany<ProductFamily, $this> */
    public function productFamilies(): HasMany
    {
        return $this->hasMany(ProductFamily::class, 'brand_id', 'brand_id');
    }
}
