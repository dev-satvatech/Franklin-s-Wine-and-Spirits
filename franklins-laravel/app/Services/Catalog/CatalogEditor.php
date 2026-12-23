<?php

namespace App\Services\Catalog;

use App\Enums\ContentSource;
use App\Models\Category;
use App\Models\Department;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\ProductTag;
use App\Models\User;
use App\Services\Products\ProductContentService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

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
        $this->log($family, $this->content->updateFamily($family, $fields, ContentSource::Staff)->updated, $staff);
    }

    /**
     * One size, with its tags.
     *
     * @param  array<string, mixed>  $fields
     * @param  list<int>  $tags
     */
    public function updateItem(ProductItem $item, array $fields, array $tags, User $staff): void
    {
        $changed = DB::transaction(function () use ($item, $fields, $tags) {
            $updated = $this->content->updateItem($item, $fields, ContentSource::Staff)->updated;
            $synced = $item->tags()->sync($tags);

            return [...$updated, ...($synced['attached'] || $synced['detached'] ? ['tags'] : [])];
        });
        $this->log($item, $changed, $staff);
    }

    /** @param  array<string, mixed>  $fields */
    public function updateDepartment(Department $department, array $fields, User $staff): void
    {
        $this->save($department, $fields, $staff);
    }

    /** A new parent changes the path. Without the field the parent stays. @param  array<string, mixed>  $fields */
    public function updateCategory(Category $category, array $fields, User $staff): void
    {
        $parent = array_key_exists('parent_category_id', $fields) ? $fields['parent_category_id'] : $category->parent_category_id;
        $this->save($category, $fields + ['category_path' => self::categoryPath($category, $parent)], $staff);
    }

    /** @param  array<string, mixed>  $fields */
    public function updateTag(ProductTag $tag, array $fields, User $staff): void
    {
        $this->save($tag, $fields, $staff);
    }

    /** "whiskey" at the top level, "whiskey/bourbon" below it. */
    public static function categoryPath(Category $category, int|string|null $parentId): string
    {
        $parent = $parentId === null ? null : Category::query()->whereKey($parentId)->value('category_path');

        return ($parent === null ? '' : $parent.'/').$category->category_slug;
    }

    /** @param  array<string, mixed>  $fields */
    private function save(Model $model, array $fields, User $staff): void
    {
        $model->fill($fields);
        $changed = array_keys($model->getDirty());
        $model->save();
        $this->log($model, $changed, $staff);
    }

    /** @param  list<string>  $changed */
    private function log(Model $model, array $changed, User $staff): void
    {
        if ($changed !== []) {
            Log::info('Catalog changed', ['in' => $model->getTable(), 'id' => $model->getKey(), 'fields' => $changed, 'by_user_id' => $staff->getKey()]);
        }
    }
}
