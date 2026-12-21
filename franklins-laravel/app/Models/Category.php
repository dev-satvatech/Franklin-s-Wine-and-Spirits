<?php

namespace App\Models;

use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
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
    'category_path',
    'category_sort_order',
    'category_thumbnail',
    'category_banner_img',
    'category_short_description',
    'category_description',
    'category_meta_title',
    'category_meta_description',
    'category_og_image',
    'category_canonical_url',
])]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    protected $table = 'categories';

    protected $primaryKey = 'category_id';

    const CREATED_AT = 'category_created_at';

    const UPDATED_AT = 'category_updated_at';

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
