<?php

namespace App\Services\BottlePos;

use App\Models\Category;
use App\Models\Department;
use Illuminate\Support\Str;

/** The website's department for a "Category Name" of BottlePOS: config/bottlepos.php first, then a department with that name or key. */
class ImportDepartments
{
    /** @var array<string, array{department_id: int, category_id: int|null}>|null */
    private ?array $known = null;

    /** @return array{department_id: int, category_id: int|null}|null null when there is none yet */
    public function find(string $name): ?array
    {
        $this->known ??= $this->load();

        return $this->known['name '.mb_strtolower($name)] ?? $this->known['key '.Str::slug($name)] ?? null;
    }

    /** Inactive, so that no empty page shows in the menu before staff looked at it. @return array{department_id: int, category_id: null} */
    public function create(string $name): array
    {
        $base = Str::limit(Str::slug($name), 100, '') ?: 'department';
        $slug = $base;
        for ($i = 2; Department::query()->where('department_slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }
        $department = Department::create([
            'department_name' => $name,
            'department_slug' => $slug,
            'department_sort_order' => (int) Department::query()->max('department_sort_order') + 10,
            'department_is_active' => false,
        ]);

        return $this->known['name '.mb_strtolower($name)] = ['department_id' => $department->getKey(), 'category_id' => null];
    }

    /** @return array<string, array{department_id: int, category_id: int|null}> */
    private function load(): array
    {
        $known = [];
        $departments = Department::query()->get(['department_id', 'department_key', 'department_name']);
        foreach ($departments as $department) {
            $place = ['department_id' => $department->getKey(), 'category_id' => null];
            $known['key '.$department->department_key] = $place;
            $known['name '.mb_strtolower($department->department_name)] = $place;
        }
        foreach (config('bottlepos.departments') as $name => [$key, $category]) {
            $department = $departments->firstWhere('department_key', $key);
            if ($department !== null) {
                $known['name '.mb_strtolower($name)] = [
                    'department_id' => $department->getKey(),
                    'category_id' => $category === null ? null : Category::query()->where('department_id', $department->getKey())
                        ->whereNull('parent_category_id')->where('category_key', $category)->value('category_id'),
                ];
            }
        }

        return $known;
    }
}
