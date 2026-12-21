<?php

namespace App\Models;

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
    'department_name',
    'department_thumbnail',
    'department_banner_img',
    'department_short_description',
    'department_description',
    'department_meta_title',
    'department_meta_description',
    'department_og_image',
    'department_canonical_url',
    'department_sort_order',
    'department_is_active',
])]
class Department extends Model
{
    /** @use HasFactory<DepartmentFactory> */
    use HasFactory;

    protected $primaryKey = 'department_id';

    const CREATED_AT = 'department_created_at';

    const UPDATED_AT = 'department_updated_at';

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'department_is_active' => 'boolean',
        ];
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
