<?php

namespace App\Services\Catalog;

use App\Enums\ContentSource;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Department;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\ProductTag;
use App\Models\User;
use App\Services\Products\ProductContentService;
use App\Support\RichText;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Staff changes to the catalog from the Admin Panel. Product content goes through ProductContentService, which refuses
 * everything BottlePOS owns. Who changed which fields is in the Laravel log.
 */
class CatalogEditor
{
    public function __construct(private readonly ProductContentService $content) {}

    /** @param  array<string, mixed>  $fields */
    public function updateProduct(ProductFamily $family, array $fields, User $staff): void
    {
        $this->log($family, $this->content->updateFamily($family, self::cleaned($fields, 'product_family_description'), ContentSource::Staff)->updated, $staff);
    }

    /**
     * One size, with its tags. The inactive ones it has can't be chosen on the page, so they stay as they are.
     *
     * @param  array<string, mixed>  $fields
     * @param  list<int>  $tags
     */
    public function updateItem(ProductItem $item, array $fields, array $tags, User $staff): void
    {
        $changed = DB::transaction(function () use ($item, $fields, $tags) {
            $updated = $this->content->updateItem($item, $fields, ContentSource::Staff)->updated;
            $inactive = $item->tags()->where('product_tag_is_active', false)->pluck('product_tags.product_tag_id')->all();
            $synced = $item->tags()->sync(array_unique([...$tags, ...$inactive]));

            return [...$updated, ...($synced['attached'] || $synced['detached'] ? ['tags'] : [])];
        });
        $this->log($item, $changed, $staff);
    }

    /** A new one (not saved yet) or a change. Its key stays, so coupons and menus still find it. @param  array<string, mixed>  $fields */
    public function saveDepartment(Department $department, array $fields, User $staff): void
    {
        $this->save($department, self::cleaned($fields, 'department_description'), $staff);
    }

    /** @throws ValidationException while it has products or categories */
    public function deleteDepartment(Department $department, User $staff): void
    {
        $this->delete($department, $department->categories()->exists() || $department->productFamilies()->exists()
            ? 'Move its products and delete its categories first.' : null, $staff);
    }

    /** A new parent or slug changes the path, also of its subcategories. Without the field the parent stays. @param  array<string, mixed>  $fields */
    public function saveCategory(Category $category, array $fields, User $staff): void
    {
        $parent = array_key_exists('parent_category_id', $fields) ? $fields['parent_category_id'] : $category->parent_category_id;
        $path = self::categoryPath($fields['category_slug'] ?? $category->category_slug, $parent);

        DB::transaction(function () use ($category, $fields, $path, $staff) {
            $this->save($category, ['category_path' => $path] + self::cleaned($fields, 'category_description'), $staff);
            if ($category->wasChanged('category_path')) {
                foreach ($category->children()->get() as $child) {
                    $child->update(['category_path' => $path.'/'.$child->category_slug]);
                }
            }
        });
    }

    /** @throws ValidationException while it has products or subcategories */
    public function deleteCategory(Category $category, User $staff): void
    {
        $this->delete($category, $category->children()->exists() || $category->productFamilies()->exists()
            ? 'Move its products and delete its subcategories first.' : null, $staff);
    }

    /** @param  array<string, mixed>  $fields */
    public function saveTag(ProductTag $tag, array $fields, User $staff): void
    {
        $this->save($tag, $fields, $staff);
    }

    /** It comes off its products. @throws ValidationException for a tag the website itself uses */
    public function deleteTag(ProductTag $tag, User $staff): void
    {
        $this->delete($tag, $tag->isBuiltIn() ? 'A tab of the home page shows the products with this tag. Set it to Inactive instead.' : null, $staff);
    }

    /** @param  array<string, mixed>  $fields */
    public function saveBrand(Brand $brand, array $fields, User $staff): void
    {
        $this->save($brand, self::cleaned($fields, 'brand_description'), $staff);
    }

    /** @throws ValidationException while it has products */
    public function deleteBrand(Brand $brand, User $staff): void
    {
        $this->delete($brand, $brand->productFamilies()->exists() ? 'Give its products another brand first, or set it to Inactive.' : null, $staff);
    }

    /** Orders keep their own copy of the coupon, so a change never touches them. @param  array<string, mixed>  $fields */
    public function saveCoupon(Coupon $coupon, array $fields, User $staff): void
    {
        $this->save($coupon, self::cleaned($fields, 'coupon_description'), $staff);
    }

    /** It leaves the carts it is in. Orders keep their copy of the code and the discount. */
    public function deleteCoupon(Coupon $coupon, User $staff): void
    {
        $this->delete($coupon, null, $staff);
    }

    /** "whiskey" at the top level, "whiskey/bourbon" below it. */
    public static function categoryPath(string $slug, int|string|null $parentId): string
    {
        $parent = $parentId === null ? null : Category::query()->whereKey($parentId)->value('category_path');

        return ($parent === null ? '' : $parent.'/').$slug;
    }

    /** @param  array<string, mixed>  $fields */
    private function save(Model $model, array $fields, User $staff): void
    {
        $model->fill($fields);
        $changed = array_keys($model->getDirty());
        $model->save();
        $this->log($model, $changed, $staff);
    }

    /** Text from the visual editor, without what the website doesn't allow. @param  array<string, mixed>  $fields  @return array<string, mixed> */
    private static function cleaned(array $fields, string $description): array
    {
        return array_key_exists($description, $fields) ? [$description => RichText::clean($fields[$description])] + $fields : $fields;
    }

    /** Its images go with it (media library). */
    private function delete(Model $model, ?string $problem, User $staff): void
    {
        if ($problem !== null) {
            throw ValidationException::withMessages(['delete' => $problem]);
        }
        DB::transaction(fn () => $model->delete());
        Log::info('Catalog entry deleted', ['in' => $model->getTable(), 'id' => $model->getKey(), 'by_user_id' => $staff->getKey()]);
    }

    /** @param  list<string>  $changed */
    private function log(Model $model, array $changed, User $staff): void
    {
        if ($changed !== []) {
            Log::info('Catalog changed', ['in' => $model->getTable(), 'id' => $model->getKey(), 'fields' => $changed, 'by_user_id' => $staff->getKey()]);
        }
    }
}
