<?php

namespace App\Models;

use App\Contracts\OwnsImages;
use App\Enums\MediaUsage;
use App\Models\Concerns\HasImages;
use App\Services\Media\ImageSlot;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A website category inside a department; parent_category_id builds subcategories.
 */
#[Fillable([
    'department_id',
    'parent_category_id',
    'category_name',
    'category_slug',
    'category_key',
    'category_path',
    'category_sort_order',
    'category_is_active',
    'category_thumbnail',
    'category_banner_img',
    'category_short_description',
    'category_description',
    'category_meta_title',
    'category_meta_description',
    'category_og_image',
    'category_canonical_url',
])]
class Category extends Model implements OwnsImages
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory, HasImages;

    protected $table = 'categories';

    protected $primaryKey = 'category_id';

    const CREATED_AT = 'category_created_at';

    const UPDATED_AT = 'category_updated_at';

    protected $attributes = [
        'category_is_active' => true,
    ];

    public static function imageSlots(): array
    {
        return [
            new ImageSlot('thumbnail', 'Thumbnail', MediaUsage::Category, ['thumb', 'card'], column: 'category_thumbnail', hint: 'The small round picture in menus. Best square, 400 × 400 px.'),
            new ImageSlot('banner', 'Banner', MediaUsage::Category, ['banner', 'large', 'share'], column: 'category_banner_img', minWidth: 800, minHeight: 200, hint: 'Across the top of the category’s page. Best 1920 × 480 px.'),
        ];
    }

    protected static function booted(): void
    {
        // The key stays when the slug is edited; unique among the categories next to it.
        static::creating(function (Category $category) {
            if (blank($category->category_key)) {
                $key = $category->category_slug;
                for ($i = 2; self::query()->where('department_id', $category->department_id)->where('parent_category_id', $category->parent_category_id)->where('category_key', $key)->exists(); $i++) {
                    $key = $category->category_slug.'-'.$i;
                }
                $category->category_key = $key;
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'category_is_active' => 'boolean',
        ];
    }

    /** Only categories that have a page on the website. @param  Builder<Category>  $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('category_is_active', true);
    }

    /** Whether it has a page on the website, as long as its department has one. */
    public function isOpen(): bool
    {
        return $this->category_is_active;
    }

    /** Its products and subcategories are in the same department, so it can only move without them. */
    public function canChangeDepartment(): bool
    {
        return ! $this->children()->exists() && ! $this->productFamilies()->exists();
    }

    /** @return BelongsTo<Department, $this> */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id', 'department_id');
    }

    /** @return BelongsTo<Category, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_category_id', 'category_id');
    }

    /** @return HasMany<Category, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_category_id', 'category_id');
    }

    /** @return HasMany<ProductFamily, $this> */
    public function productFamilies(): HasMany
    {
        return $this->hasMany(ProductFamily::class, 'category_id', 'category_id');
    }
}
