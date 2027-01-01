<?php

namespace App\Models;

use App\Contracts\OwnsImages;
use App\Enums\MediaUsage;
use App\Models\Concerns\HasImages;
use App\Services\Media\ImageSlot;
use App\Services\Media\SiteImages;
use App\Services\Settings\StoreSettings;
use Database\Factories\DepartmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A shop department (Wine, Spirits, Beer, THC, Extras).
 */
#[Fillable([
    'department_slug',
    'department_key',
    'department_name',
    'department_thumbnail',
    'department_banner_img',
    'department_placeholder_img',
    'department_short_description',
    'department_description',
    'department_meta_title',
    'department_meta_description',
    'department_og_image',
    'department_canonical_url',
    'department_sort_order',
    'tax',
    'department_is_active',
])]
class Department extends Model implements OwnsImages
{
    /** @use HasFactory<DepartmentFactory> */
    use HasFactory, HasImages;

    protected $primaryKey = 'department_id';

    const CREATED_AT = 'department_created_at';

    const UPDATED_AT = 'department_updated_at';

    public static function imageSlots(): array
    {
        return [
            new ImageSlot('thumbnail', 'Thumbnail', MediaUsage::Department, ['thumb', 'card'], column: 'department_thumbnail', hint: 'The small round picture in menus. Best square, 400 × 400 px.'),
            new ImageSlot('banner', 'Banner', MediaUsage::Department, ['banner', 'large'], column: 'department_banner_img', minWidth: 800, minHeight: 200, hint: 'Across the top of the department’s page. Best 1920 × 480 px.'),
            new ImageSlot('og_image', 'Sharing image', MediaUsage::Department, ['share', 'thumb'], column: 'department_og_image', minWidth: 600, minHeight: 315, hint: 'Shown when someone shares the page. Best 1200 × 630 px.'),
            new ImageSlot('placeholder', 'Product placeholder', MediaUsage::Product, ['thumb', 'card', 'large', 'email'], column: 'department_placeholder_img', minWidth: 200, minHeight: 200, hint: 'For products of this department without an image. Without one, the default placeholder from Settings shows.'),
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Department $department) {
            // The key stays when the slug is edited. A later department may get a slug that was once another's.
            if (blank($department->department_key)) {
                $key = $department->department_slug;
                for ($i = 2; self::query()->where('department_key', $key)->exists(); $i++) {
                    $key = $department->department_slug.'-'.$i;
                }
                $department->department_key = $key;
            }
            $drawing = "assets/img/placeholders/{$department->department_key}.svg";
            if ($department->department_placeholder_img === null && is_file(public_path($drawing))) {
                $department->department_placeholder_img = $drawing;
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'department_is_active' => 'boolean',
            'tax' => 'decimal:2',
        ];
    }

    public function imageFallback(string $slot): ?array
    {
        return $slot === 'placeholder' ? ['url' => app(SiteImages::class)->placeholder(), 'note' => 'The default placeholder from Settings shows now'] : null;
    }

    /** Its own sales tax rate to calculate with: 0.07 when "tax" is 7 (percent). Null: none is set, or a broken one, so the store tax rate counts (TaxCalculator::rateFor). */
    public function taxRate(): ?float
    {
        return StoreSettings::taxFraction($this->tax);
    }

    /** Whether it has a page on the website. */
    public function isOpen(): bool
    {
        return $this->department_is_active;
    }

    /** @return HasMany<Category, $this> */
    public function categories(): HasMany
    {
        return $this->hasMany(Category::class, 'department_id', 'department_id');
    }

    /** @return HasMany<ProductFamily, $this> */
    public function productFamilies(): HasMany
    {
        return $this->hasMany(ProductFamily::class, 'department_id', 'department_id');
    }
}
