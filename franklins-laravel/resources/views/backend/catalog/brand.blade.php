{{-- Adding or editing a brand. $brand, $products: its newest products (not on a new brand) --}}
@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings', 'quill/quill.snow.css', 'admin-catalog', 'admin-media'], 'js' => ['quill/quill.js', 'admin-editor', 'admin-media', 'admin-catalog']])

@php($new = ! $brand->exists)
@section('title', $new ? 'Add brand' : $brand->brand_name)
@section('page_class', 'page--detail')

@section('content')
@include('backend.partials.breadcrumbs', ['url' => route('admin.brands.index'), 'label' => 'Back to brands'])
<div class="detail-head" data-part="head">
  @includeWhen($new, 'backend.catalog.partials.new-head', ['title' => 'Add brand', 'meta' => 'You can choose it for products after you save.'])
  @includeUnless($new, 'backend.catalog.partials.brand-head')
</div>

<div class="detail-grid">
  <section class="card" aria-labelledby="content-title">
    <h2 class="card__title" id="content-title">Brand</h2>
    <form method="post" action="{{ $new ? route('admin.brands.store') : route('admin.brands.update', $brand) }}" class="settings-form" data-catalog-form novalidate>
      @csrf
      @unless ($new) @method('PUT') @endunless
      <x-backend.editable :can="$new ? 'brands.create' : 'brands.edit'" :button="$new ? 'Add brand' : 'Save changes'">
        <div class="settings-fields">
          <x-backend.field name="brand_name" label="Name" required maxlength="255" :value="$brand->brand_name" />
          <x-backend.field name="brand_slug" label="Slug" :optional="$new" :required="! $new" maxlength="100" spellcheck="false" :value="$brand->brand_slug" :data-slug-from="$new ? 'brand_name' : null"
            :hint="$new ? 'The address on the website, made from the name. You can change it.' : 'The address on the website. Old links stop working when it changes.'" />
          <x-backend.status-switch name="brand_is_active" wide :value="(int) $brand->brand_is_active" hint="An inactive brand has no page and leaves “Shop by brand”. Its products stay for sale and keep its name." />
          <x-backend.field name="brand_since" label="Founded in" optional type="number" min="1000" :max="now()->year" inputmode="numeric" :value="$brand->brand_since" hint="Kept for later. The website doesn’t show it yet." />
          <x-backend.field name="brand_website" label="Brand’s own website" optional type="url" maxlength="255" placeholder="https://" :value="$brand->brand_website" hint="Kept for later. The website doesn’t show it yet." />
          <x-backend.field name="brand_short_description" label="Short description" optional type="textarea" rows="2" maxlength="500" :value="$brand->brand_short_description" hint="Used where there is no description or SEO description." />
          <x-backend.field name="brand_description" label="Description" optional type="textarea" rows="4" maxlength="20000" :value="$brand->brand_description" data-rich-text hint="Shown on the brand’s page, under the products." />
          <x-backend.field name="brand_license" label="License" optional type="textarea" rows="2" maxlength="5000" :value="$brand->brand_license" hint="For staff. The website doesn’t show it." />
          <x-backend.field name="brand_meta_title" label="SEO title" optional wide maxlength="255" :value="$brand->brand_meta_title" />
          <x-backend.field name="brand_meta_description" label="SEO description" optional type="textarea" rows="2" maxlength="500" :value="$brand->brand_meta_description" />
          <x-backend.field name="brand_canonical_url" label="Canonical address" optional wide type="url" maxlength="255" placeholder="https://" :value="$brand->brand_canonical_url" hint="Kept for later. The website doesn’t use it yet." />
        </div>
      </x-backend.editable>
    </form>
  </section>

  <div class="stack">
  @include('backend.catalog.partials.images-card', ['module' => 'brands', 'model' => $brand])
  @unless ($new)
  @php($count = $brand->product_families_count)
  <section class="card" aria-labelledby="products-title">
    <h2 class="card__title" id="products-title">Products <span class="chip">{{ $count }}</span></h2>
    @if ($products->isEmpty())
      <p class="settings-text">No product has this brand yet. Choose it on a product’s page.</p>
    @else
      <ul class="plain-list plain-list--rows">
        @foreach ($products as $family)
          <li>
            <span class="cell-stack"><x-backend.link can="products.view" :href="route('admin.products.show', $family)">{{ $family->product_family_name }}</x-backend.link><small>{{ $family->items_count }} {{ Str::plural('size', $family->items_count) }}</small></span>
            <span class="status status--{{ $family->product_family_status->css() }}">{{ $family->product_family_status->label() }}</span>
          </li>
        @endforeach
      </ul>
      @if ($count > $products->count())
        <p class="settings-hint">The {{ $products->count() }} newest of {{ $count }}. @can('products.view')<a href="{{ route('admin.products.index', ['q' => $brand->brand_name]) }}">Search the products for “{{ $brand->brand_name }}”</a>@endcan</p>
      @endif
    @endif
  </section>
  @include('backend.catalog.partials.delete-card', [
    'can' => 'brands.delete', 'url' => route('admin.brands.destroy', $brand), 'noun' => 'brand', 'name' => $brand->brand_name,
    'blocked' => $count > 0 ? 'It can’t be deleted while it has products. Set it to Inactive to hide it.' : null,
    'note' => 'It has no products. Its images are deleted too.',
  ])
  @endunless
  </div>
</div>
@endsection
