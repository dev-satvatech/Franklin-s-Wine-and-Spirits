<?php

namespace App\Http\Requests\Backend\Catalog;

use Illuminate\Validation\Rule;

class SaveDepartmentRequest extends CatalogRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = $this->pageRules('department');
        $rules['department_slug'][] = Rule::unique('departments', 'department_slug')->ignore($this->route('department'));

        return $rules;
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->slugFromName('department');
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['department_slug.unique' => 'Another department already has this slug.'] + parent::messages();
    }
}
