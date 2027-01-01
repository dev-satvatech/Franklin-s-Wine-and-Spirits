<?php

namespace App\Http\Requests\Backend\Catalog;

use App\Rules\TaxRate;
use Illuminate\Validation\Rule;

class SaveDepartmentRequest extends CatalogRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = $this->pageRules('department');
        $rules['department_slug'][] = Rule::unique('departments', 'department_slug')->ignore($this->route('department'));

        // Tax rates are for the people who may change the store tax rate. For others the field is locked, so what they send is left out.
        if ($this->user()->can('storeback.settings')) {
            $rules['tax'] = ['nullable', new TaxRate];
        }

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
