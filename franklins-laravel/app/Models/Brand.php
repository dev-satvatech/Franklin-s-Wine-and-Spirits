<?php

namespace App\Models;

use Database\Factories\BrandFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A brand (PIM-owned).
 */
#[Fillable([
    'brand_name',
    'brand_slug',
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
class Brand extends Model
{
    /** @use HasFactory<BrandFactory> */
    use HasFactory;

    protected $primaryKey = 'brand_id';

    const CREATED_AT = 'brand_created_at';

    const UPDATED_AT = 'brand_updated_at';

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'brand_since' => 'integer',
        ];
    }

    /** @return HasMany<ProductFamily, $this> */
    public function productFamilies(): HasMany
    {
        return $this->hasMany(ProductFamily::class, 'brand_id', 'brand_id');
    }
}
