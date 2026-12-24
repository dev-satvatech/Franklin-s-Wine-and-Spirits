<?php

namespace App\Http\Requests\Backend\Catalog;

use App\Models\Category;
use App\Services\Catalog\CatalogEditor;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * A category stays in its department while it has products or subcategories, because those belong to the same one. There are two
 * levels: a parent is a top-level category, and a category with subcategories can't get a parent.
 */
class SaveCategoryRequest extends CatalogRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // These two are not sent when they can't be changed.
            'department_id' => [...($this->route('category') === null ? [] : ['sometimes']), 'required', 'integer', Rule::exists('departments', 'department_id')],
            'parent_category_id' => ['nullable', 'integer'],
        ] + $this->pageRules('category');
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->slugFromName('category');
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->hasAny(['department_id', 'parent_category_id', 'category_slug'])) {
                return;
            }
            /** @var Category $category */
            $category = $this->route('category') ?? new Category(['department_id' => $this->integer('department_id')]);
            $departmentId = $this->integer('department_id', $category->department_id);
            $parentId = $this->has('parent_category_id') ? $this->input('parent_category_id') : $category->parent_category_id;

            if ($departmentId !== $category->department_id && ! $category->canChangeDepartment()) {
                $validator->errors()->add('department_id', 'Move its products and subcategories first: they belong to the same department.');

                return;
            }
            if ($parentId !== null && $problem = $this->parentProblem($category, (int) $parentId, $departmentId)) {
                $validator->errors()->add('parent_category_id', $problem);

                return;
            }
            $path = CatalogEditor::categoryPath($slug = $this->input('category_slug', $category->category_slug), $parentId);
            if (Category::query()->where('category_path', $path)->whereKeyNot($category->getKey())->exists()) {
                $validator->errors()->add($slug === $category->category_slug ? 'parent_category_id' : 'category_slug', "Another category already has the address “{$path}”. Choose a different slug, such as “{$slug}-2”.");
            }
        }];
    }

    private function parentProblem(Category $category, int $parentId, int $departmentId): ?string
    {
        $parent = Category::query()->find($parentId);

        return match (true) {
            $parent === null || $parent->is($category) => 'Choose another category as the parent.',
            $parent->department_id !== $departmentId => 'The parent must be in the same department.',
            $parent->parent_category_id !== null => 'The parent must be a top-level category.',
            $category->exists && $category->children()->exists() => 'This category has subcategories, so it can’t be under another one.',
            default => null,
        };
    }
}
