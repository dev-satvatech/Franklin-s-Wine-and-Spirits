@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings', 'admin-catalog'], 'js' => ['admin-catalog']])

@section('title', $department->department_name)
@section('page_class', 'page--detail')

@section('content')
@include('backend.partials.breadcrumbs', ['url' => route('admin.departments.index'), 'label' => 'Back to departments'])
<div class="detail-head" data-part="head">
  @include('backend.catalog.partials.department-head')
</div>

<div class="detail-grid">
  <section class="card" aria-labelledby="content-title">
    <h2 class="card__title" id="content-title">Department</h2>
    <form method="post" action="{{ route('admin.departments.update', $department) }}" class="settings-form" data-catalog-form novalidate>
      @csrf
      @method('PUT')
      <div class="settings-fields">
        <x-backend.field name="department_name" label="Name" required maxlength="255" :value="$department->department_name" />
        <x-backend.field name="department_sort_order" label="Sort order" type="number" min="0" max="65535" required :value="$department->department_sort_order" hint="Lower numbers come first." />
        <x-backend.field name="department_is_active" label="Status" wide :options="['1' => 'Active', '0' => 'Inactive']" :value="(int) $department->department_is_active" hint="An inactive department has no shop page and leaves the menus." />
      </div>
      @include('backend.catalog.partials.page-fields', ['model' => $department, 'prefix' => 'department'])
      <div class="settings-form__actions"><button type="submit" class="btn btn--primary">Save changes</button></div>
    </form>
  </section>

  <section class="card" aria-labelledby="about-title">
    <h2 class="card__title" id="about-title">In this department</h2>
    <dl class="kv kv--rows">
      <div><dt>Categories</dt><dd><a href="{{ route('admin.categories.index', ['department' => $department->department_id]) }}">{{ $department->categories_count }}</a></dd></div>
      <div><dt>Products</dt><dd><a href="{{ route('admin.products.index', ['department' => $department->department_id]) }}">{{ $department->product_families_count }}</a></dd></div>
      <div><dt>Address</dt><dd>/shop/{{ $department->department_slug }}</dd></div>
    </dl>
    <p class="settings-hint">The address can’t be changed: menus, collections and coupons use it.</p>
  </section>
</div>
@endsection
