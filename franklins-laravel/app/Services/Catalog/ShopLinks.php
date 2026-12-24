<?php

namespace App\Services\Catalog;

use App\Models\Category;
use App\Models\Department;
use App\Support\MediaUrl;
use Illuminate\Support\Collection;

/**
 * The departments and top-level categories for the links that are written in the templates. The templates name them by key,
 * which never changes; the address has today's slug. A page that is switched off or deleted gets no link. Two queries per
 * request (and two for uploaded thumbnails, when there are any), however many parts of the page ask.
 */
class ShopLinks
{
    /** Departments that have a place of their own in the menus. */
    public const BUILT_IN = ['wine', 'spirits', 'beer', 'thc', 'extras'];

    /** @var Collection<string, Department>|null by key */
    private ?Collection $departments = null;

    /** True unless the department, or its category, is switched off or deleted. */
    public function open(string $department, ?string $category = null): bool
    {
        // An empty catalog (a new installation) hides nothing.
        if ($this->all()->isEmpty()) {
            return true;
        }

        return $this->find($department, $category)?->isOpen() ?? false;
    }

    /** The page of a department or category, or the whole shop when it has none. */
    public function url(string $department, ?string $category = null): string
    {
        if (! $this->open($department, $category)) {
            return url('/shop');
        }

        return url('/shop/'.implode('/', array_filter([
            $this->all()->get($department)->department_slug ?? $department,
            $category === null ? null : ($this->find($department, $category)->category_slug ?? $category),
        ])));
    }

    /** The thumbnail staff uploaded, or null: the template has its own picture. */
    public function image(string $department, ?string $category = null): ?string
    {
        $page = $this->find($department, $category);

        return $page === null || ! self::hasUpload($page) ? null : MediaUrl::of($page->getFirstMedia('thumbnail'), 'thumb');
    }

    /** Every department that is switched on, in the order staff set, for the footer. @return Collection<string, Department> */
    public function departments(): Collection
    {
        return $this->all()->filter->isOpen();
    }

    /** Departments staff added, for the menus. @return Collection<string, Department> */
    public function added(): Collection
    {
        return $this->all()->except(self::BUILT_IN)->filter->isOpen();
    }

    private function find(string $department, ?string $category): Department|Category|null
    {
        $found = $this->all()->get($department);

        return $category === null || ! $found?->isOpen() ? $found : $found->categories->firstWhere('category_key', $category);
    }

    /** @return Collection<string, Department> */
    private function all(): Collection
    {
        if ($this->departments === null) {
            $departments = Department::query()
                ->with(['categories' => fn ($q) => $q->whereNull('parent_category_id')])
                ->orderBy('department_sort_order')->orderBy('department_name')->get();
            if ($departments->concat($departments->flatMap->categories)->contains(self::hasUpload(...))) {
                $departments->load(['media', 'categories.media']);
            }
            $this->departments = $departments->keyBy('department_key');
        }

        return $this->departments;
    }

    /** The column holds the path of an upload; a picture that came with the website is under assets/. */
    private static function hasUpload(Department|Category $page): bool
    {
        return str_starts_with((string) ($page instanceof Department ? $page->department_thumbnail : $page->category_thumbnail), 'storage/');
    }
}
