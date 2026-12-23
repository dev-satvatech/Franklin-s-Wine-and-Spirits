@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings', 'admin-catalog'], 'js' => ['admin-catalog']])

@php
  $hasChildren = $category->children->isNotEmpty();
  $fixed = $hasChildren || $category->product_families_count > 0;
@endphp
@section('title', $category->category_name)
@section('page_class', 'page--detail')

@section('content')
@include('backend.partials.breadcrumbs', ['url' => route('admin.categories.index'), 'label' => 'Back to categories'])
<div class="detail-head" data-part="head">
  @include('backend.catalog.partials.category-head')
</div>

<div class="detail-grid">
  <section class="card" aria-labelledby="content-title">
    <h2 class="card__title" id="content-title">Category</h2>
    <form method="post" action="{{ route('admin.categories.update', $category) }}" class="settings-form" data-catalog-form novalidate>
      @csrf
      @method('PUT')
      <div class="settings-fields">
        <x-backend.field name="category_name" label="Name" required maxlength="255" :value="$category->category_name" />
        <x-backend.field name="category_sort_order" label="Sort order" type="number" min="0" max="65535" required :value="$category->category_sort_order" hint="Lower numbers come first." />
        <x-backend.field name="department_id" label="Department" :options="$departments" :value="$category->department_id" :disabled="$fixed" :hint="$fixed ? 'Can’t change while it has products or subcategories.' : null" />
        <x-backend.field name="parent_category_id" label="Parent category" :options="['' => 'None (top level)']" :groups="$parents" :value="$category->parent_category_id" :disabled="$hasChildren" data-by-department="department_id"
          :hint="$hasChildren ? 'It has subcategories, so it stays at the top level.' : 'Subcategories have no shop page of their own. Their products show under the parent.'" />
        <x-backend.field name="category_is_active" label="Status" wide :options="['1' => 'Active', '0' => 'Inactive']" :value="(int) $category->category_is_active" hint="An inactive category has no shop page and leaves the menus. Its products stay in the department." />
      </div>
      @include('backend.catalog.partials.page-fields', ['model' => $category, 'prefix' => 'category'])
      <div class="settings-form__actions"><button type="submit" class="btn btn--primary">Save changes</button></div>
    </form>
  </section>

  <div class="stack">
    <section class="card" aria-labelledby="about-title">
      <h2 class="card__title" id="about-title">In this category</h2>
      <dl class="kv kv--rows">
        <div><dt>Products</dt><dd><a href="{{ route('admin.products.index', ['category' => $category->category_id]) }}">{{ $category->product_families_count }}</a></dd></div>
        <div><dt>Slug</dt><dd>{{ $category->category_slug }}</dd></div>
      </dl>
      <p class="settings-hint">The slug can’t be changed: menus, collections and coupons use it.</p>
    </section>
    <section class="card" aria-labelledby="children-title">
      <h2 class="card__title" id="children-title">Subcategories</h2>
      @if ($hasChildren)
        <ul class="plain-list" role="list">
          @foreach ($category->children as $child)
            <li><a href="{{ route('admin.categories.show', $child) }}">{{ $child->category_name }}</a>@unless ($child->category_is_active) <span class="status status--completed">Inactive</span>@endunless</li>
          @endforeach
        </ul>
      @else
        <p class="info__muted">None.</p>
      @endif
    </section>
  </div>
</div>
@endsection
