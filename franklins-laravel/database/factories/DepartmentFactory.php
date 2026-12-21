<?php

namespace Database\Factories;

use App\Models\Department;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Department>
 */
class DepartmentFactory extends Factory
{
    public function definition(): array
    {
        $slug = fake()->unique()->slug(1);

        return [
            'department_slug' => $slug,
            'department_name' => ucfirst($slug),
            'department_is_active' => true,
        ];
    }
}
