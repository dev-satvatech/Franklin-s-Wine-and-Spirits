<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Department;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    public function definition(): array
    {
        $slug = fake()->unique()->slug(1);

        return [
            'department_id' => Department::factory(),
            'parent_category_id' => null,
            'category_name' => ucfirst($slug),
            'category_slug' => $slug,
            'category_path' => $slug,
        ];
    }

    /** A subcategory in the same department; its path is built from the parent's. */
    public function childOf(Category $parent): static
    {
        return $this->state([
            'department_id' => $parent->department_id,
            'parent_category_id' => $parent->category_id,
        ])->afterMaking(function (Category $category) use ($parent) {
            $category->category_path = $parent->category_path.'/'.$category->category_slug;
        });
    }
}
