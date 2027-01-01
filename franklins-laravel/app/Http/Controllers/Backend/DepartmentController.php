<?php

namespace App\Http\Controllers\Backend;

use App\Http\Requests\Backend\Catalog\SaveDepartmentRequest;
use App\Models\Department;
use App\Services\Admin\Catalog\DepartmentListing;
use App\Services\Catalog\CatalogEditor;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DepartmentController extends CatalogController
{
    public function index(Request $request, DepartmentListing $listing): View|JsonResponse
    {
        return $this->list($request, $listing, 'backend.catalog.departments-list', [
            'title' => 'Departments', 'add' => ['url' => route('admin.departments.create'), 'label' => 'Add department', 'can' => 'departments.create'], 'intro' => 'The top level of the shop. Every product and category belongs to one.',
        ]);
    }

    public function create(): View
    {
        return view('backend.catalog.department', ['department' => new Department(['department_sort_order' => min(65535, (int) Department::max('department_sort_order') + 10), 'department_is_active' => true])]);
    }

    public function store(SaveDepartmentRequest $request, CatalogEditor $editor): RedirectResponse
    {
        $editor->saveDepartment($department = new Department, $request->validated(), $request->user());

        return redirect()->route('admin.departments.show', $department)->with('status', 'Department added. You can add its images now.');
    }

    public function show(Department $department): View
    {
        return view('backend.catalog.department', ['department' => $department->loadCount(['categories', 'productFamilies'])]);
    }

    public function update(SaveDepartmentRequest $request, Department $department, CatalogEditor $editor): JsonResponse|RedirectResponse
    {
        $editor->saveDepartment($department, $request->validated(), $request->user());

        return $this->saved($request, 'Department saved', [
            'head' => view('backend.catalog.partials.department-head', ['department' => $department])->render(),
            'tax' => view('backend.catalog.partials.department-tax', ['department' => $department])->render(),
        ], route('admin.departments.show', $department));
    }

    public function destroy(Request $request, Department $department, CatalogEditor $editor): RedirectResponse
    {
        $editor->deleteDepartment($department, $request->user());

        return redirect()->route('admin.departments.index')->with('status', 'Department deleted.');
    }
}
