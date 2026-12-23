<?php

namespace App\Http\Requests\Backend\Catalog;

class UpdateDepartmentRequest extends CatalogRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return $this->pageRules('department');
    }
}
