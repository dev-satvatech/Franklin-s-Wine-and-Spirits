@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings', 'quill/quill.snow.css', 'admin-catalog', 'admin-media'], 'js' => ['quill/quill.js', 'admin-editor', 'admin-media', 'admin-catalog']])

@php
  $new = ! $category->exists;
  $hasChildren = $category->children->isNotEmpty();
  $fixed = $hasChildren || $category->product_families_count > 0;
@endphp
@section('title', $new ? 'Add category' : $category->category_name)
@section('page_class', 'page--detail')

@section('content')
@include('backend.partials.breadcrumbs', ['url' => route('admin.categories.index'), 'label' => 'Back to categories'])
<div class="detail-head" data-part="head">
  @includeWhen($new, 'backend.catalog.partials.new-head', ['title' => 'Add category', 'meta' => 'A category or subcategory of a department.'])
  @includeUnless($new, 'backend.catalog.partials.category-head')
</div>

<div class="detail-grid">
  <section class="card" aria-labelledby="content-title">
    <h2 class="card__title" id="content-title">Category</h2>
    <form method="post" action="{{ $new ? route('admin.categories.store') : route('admin.categories.update', $category) }}" class="settings-form" data-department-form @if ($new) data-once @else data-catalog-form @endif novalidate>
      @csrf
      @unless ($new) @method('PUT') @endunless
      <x-backend.editable :can="$new ? 'categories.create' : 'categories.edit'" :button="$new ? 'Add category' : 'Save changes'">
        <div class="settings-fields">
          <x-backend.field name="category_name" label="Name" required maxlength="255" :value="$category->category_name" />
          <x-backend.field name="category_sort_order" label="Sort order" type="number" min="0" max="65535" required :value="$category->category_sort_order" hint="Lower numbers come first." />
          <x-backend.field name="department_id" label="Department" :options="$departments" :value="$category->department_id" :disabled="$fixed" :hint="$fixed ? 'Can’t change while it has products or subcategories.' : null" />
          <x-backend.field name="parent_category_id" label="Parent category" :options="['' => 'None (top level)']" :groups="$parents" :value="$category->parent_category_id" :disabled="$hasChildren" data-by-department="department_id"
            :hint="$hasChildren ? 'It has subcategories, so it stays at the top level.' : 'Subcategories have no shop page of their own. Their products show under the parent.'" />
          <x-backend.status-switch name="category_is_active" wide :value="(int) $category->category_is_active" hint="An inactive category has no shop page and leaves the menus. Its products stay in the department." />
        </div>
        @include('backend.catalog.partials.page-fields', ['model' => $category, 'prefix' => 'category'])
      </x-backend.editable>
    </form>
  </section>

  <div class="stack">
    @include('backend.catalog.partials.images-card', ['module' => 'categories', 'model' => $category])
    @unless ($new)
    <section class="card" aria-labelledby="about-title">
      <h2 class="card__title" id="about-title">In this category</h2>
      <dl class="kv kv--rows">
        <div><dt>Products</dt><dd><x-backend.link can="products.view" :href="route('admin.products.index', ['category' => $category->category_id])">{{ $category->product_families_count }}</x-backend.link></dd></div>
        <div><dt>Fixed key</dt><dd>{{ $category->category_key }}</dd></div>
      </dl>
      <p class="settings-hint">The menus find the category by its key, so they keep working when you change the slug.</p>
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
    @include('backend.catalog.partials.delete-card', [
      'can' => 'categories.delete', 'url' => route('admin.categories.destroy', $category), 'noun' => 'category', 'name' => $category->category_name,
      'blocked' => $fixed ? 'It can’t be deleted while it has products or subcategories. Set it to Inactive to hide it.' : null,
      'note' => 'It has no products or subcategories. Its images are deleted too.',
    ])
    @endunless
  </div>
</div>
@endsection
