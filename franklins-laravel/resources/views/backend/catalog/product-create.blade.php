{{-- A new product family with its product items, saved together. $tags, $departments, $categories, $brand: the one chosen before an error, or null --}}
@use('App\Enums\ProductStatus')
@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings', 'select2/select2.min.css', 'quill/quill.snow.css', 'admin-catalog'], 'js' => ['jquery/jquery.min.js', 'select2/select2.min.js', 'admin-search-select', 'quill/quill.js', 'admin-editor', 'admin-catalog']])

@section('title', 'Create Product Family')
@section('page_class', 'page--detail page--settings') {{-- room to scroll the button clear of an error message --}}

@section('content')
@include('backend.partials.breadcrumbs', ['url' => route('admin.products.index'), 'label' => 'Back to products'])
<div class="detail-head">
  @include('backend.catalog.partials.new-head', ['title' => 'Create Product Family', 'meta' => 'One product page with one or more product items, such as its sizes. They are saved together. You can add images after that.'])
</div>

<form method="post" action="{{ route('admin.products.store') }}" class="stack" data-catalog-form novalidate>
  @csrf
  <section class="card" aria-labelledby="content-title">
    <h2 class="card__title" id="content-title">Product family</h2>
    <div class="settings-fields">
      <x-backend.field name="product_family_name" label="Name" required maxlength="255" />
      <x-backend.field name="product_family_slug" label="Slug" optional maxlength="255" spellcheck="false" data-slug-from="product_family_name" hint="The product’s address, made from the name. You can change it." />
      <x-backend.field name="department_id" label="Department" required :options="['' => 'Choose a department'] + $departments" />
      <x-backend.field name="category_id" label="Category" :options="['' => 'No category']" :groups="$categories" data-by-department="department_id" />
      <x-backend.field name="brand_id" label="Brand" :options="['' => 'No brand'] + ($brand ? [$brand->brand_id => $brand->brand_name] : [])" :data-search-select="route('admin.brands.search')" data-noun="brand" />
      <x-backend.status-switch name="product_family_status" :on="ProductStatus::Published->value" :off="ProductStatus::Draft->value" :value="ProductStatus::Draft->value" no="Draft" hint="For the product and all its items. A draft is not on the website." />
      <x-backend.field name="product_family_description" label="Description" optional type="textarea" rows="6" maxlength="20000" data-rich-text />
      <x-backend.field name="product_family_tasting_notes" label="Tasting notes" optional type="textarea" rows="3" maxlength="5000" />
      @include('backend.catalog.partials.family-details', ['family' => null])
      <x-backend.field name="product_family_meta_title" label="SEO title" optional wide maxlength="255" />
      <x-backend.field name="product_family_meta_description" label="SEO description" optional type="textarea" rows="2" maxlength="500" />
    </div>
  </section>

  <section class="card" aria-labelledby="items-title" data-new-items>
    <h2 class="card__title" id="items-title">Product items</h2>
    <p class="settings-text">One for each size or pack you sell. Price and stock can’t be typed here: they come from BottlePOS with the next import that has the same UPC. Until then the item can’t be ordered.</p>
    @foreach (array_filter(array_keys((array) old('items', [0 => []])), is_int(...)) ?: [0] as $i)
      @include('backend.catalog.partials.new-item')
    @endforeach
    <template data-item-template>@include('backend.catalog.partials.new-item', ['i' => '__i__'])</template>
    <div><button type="button" class="btn btn--secondary" data-item-add hidden>Add another product item</button></div>
  </section>

  <div class="new-product__actions">
    <a class="btn btn--secondary" href="{{ route('admin.products.index') }}">Cancel</a>
    <button type="submit" class="btn btn--primary">Create Product Family</button>
  </div>
</form>
@endsection
