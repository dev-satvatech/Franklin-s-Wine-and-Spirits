<?php

namespace Database\Factories;

use App\Models\Category;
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
            'parent_id' => null,
            'name' => ucfirst($slug),
            'slug' => $slug,
            'path' => $slug,
            'sort_order' => 0,
        ];
    }

    /** A child category; its path is built from the parent's path and its own slug. */
    public function childOf(Category $parent): static
    {
        return $this->state(['parent_id' => $parent->id])
            ->afterMaking(function (Category $category) use ($parent) {
                $category->path = $parent->path.'/'.$category->slug;
            });
    }
}
