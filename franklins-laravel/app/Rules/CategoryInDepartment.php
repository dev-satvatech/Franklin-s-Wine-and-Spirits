<?php

namespace App\Rules;

use App\Models\Category;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;

/** A product family's category, when it has one, must be in the family's department (department_id in the same data). */
class CategoryInDepartment implements DataAwareRule, ValidationRule
{
    /** @var array<string, mixed> */
    private array $data = [];

    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $departmentId = $this->data['department_id'] ?? null;
        if ($value === null || $departmentId === null) {
            return;
        }

        if ((int) Category::whereKey($value)->value('department_id') !== (int) $departmentId) {
            $fail('The category must belong to the product\'s department.');
        }
    }
}
