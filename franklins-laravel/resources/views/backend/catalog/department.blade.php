@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings', 'quill/quill.snow.css', 'admin-catalog', 'admin-media'], 'js' => ['quill/quill.js', 'admin-editor', 'admin-media', 'admin-catalog']])

@php($new = ! $department->exists)
@section('title', $new ? 'Add department' : $department->department_name)
@section('page_class', 'page--detail')

@section('content')
@include('backend.partials.breadcrumbs', ['url' => route('admin.departments.index'), 'label' => 'Back to departments'])
<div class="detail-head" data-part="head">
  @includeWhen($new, 'backend.catalog.partials.new-head', ['title' => 'Add department', 'meta' => 'A new part of the shop, with its own page and a link in the menus.'])
  @includeUnless($new, 'backend.catalog.partials.department-head')
</div>

<div class="detail-grid">
  <section class="card" aria-labelledby="content-title">
    <h2 class="card__title" id="content-title">Department</h2>
    <form method="post" action="{{ $new ? route('admin.departments.store') : route('admin.departments.update', $department) }}" class="settings-form" @if ($new) data-once @else data-catalog-form @endif novalidate>
      @csrf
      @unless ($new) @method('PUT') @endunless
      <x-backend.editable :can="$new ? 'departments.create' : 'departments.edit'" :button="$new ? 'Add department' : 'Save changes'">
        <div class="settings-fields">
          <x-backend.field name="department_name" label="Name" required maxlength="255" :value="$department->department_name" />
          <x-backend.field name="department_sort_order" label="Sort order" type="number" min="0" max="65535" required :value="$department->department_sort_order" hint="Lower numbers come first." />
          <x-backend.status-switch name="department_is_active" wide :value="(int) $department->department_is_active" hint="An inactive department has no shop page and leaves the menus." />
          @inject('tax', 'App\Services\Orders\TaxCalculator')
          @php($mayTax = Gate::allows('storeback.settings'))
          <x-backend.field name="tax" label="Department tax rate (%)" type="number" min="0" :max="\App\Services\Settings\StoreSettings::MAX_TAX_RATE" step="0.01" wide optional :disabled="! $mayTax"
            :value="$department->taxRate() === null ? null : (float) $department->tax" :placeholder="rtrim($tax->rateLabel(), '%').' (store tax rate)'"
            :hint="'If left empty, the default store tax rate ('.$tax->rateLabel().') will be used. 0 means its products are not taxed.'.($mayTax ? '' : ' Only people who can change the store tax rate can change it.')" />
          <div class="edit-field--wide" data-part="tax">@include('backend.catalog.partials.department-tax')</div>
        </div>
        @include('backend.catalog.partials.page-fields', ['model' => $department, 'prefix' => 'department'])
      </x-backend.editable>
    </form>
  </section>

  <div class="stack">
  @include('backend.catalog.partials.images-card', ['module' => 'departments', 'model' => $department])
  @unless ($new)
  <section class="card" aria-labelledby="about-title">
    <h2 class="card__title" id="about-title">In this department</h2>
    <dl class="kv kv--rows">
      <div><dt>Categories</dt><dd><x-backend.link can="categories.view" :href="route('admin.categories.index', ['department' => $department->department_id])">{{ $department->categories_count }}</x-backend.link></dd></div>
      <div><dt>Products</dt><dd><x-backend.link can="products.view" :href="route('admin.products.index', ['department' => $department->department_id])">{{ $department->product_families_count }}</x-backend.link></dd></div>
      <div><dt>Fixed key</dt><dd>{{ $department->department_key }}</dd></div>
    </dl>
    <p class="settings-hint">Coupons and the menus find the department by its key, so they keep working when you change the slug.</p>
  </section>
  @include('backend.catalog.partials.delete-card', [
    'can' => 'departments.delete', 'url' => route('admin.departments.destroy', $department), 'noun' => 'department', 'name' => $department->department_name,
    'blocked' => $department->categories_count + $department->product_families_count > 0 ? 'It can’t be deleted while it has products or categories. Set it to Inactive to hide it.' : null,
    'note' => 'It has no products or categories. Its images are deleted too.',
  ])
  @endunless
  </div>
</div>
@endsection
