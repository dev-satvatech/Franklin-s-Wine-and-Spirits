{{-- A product's page. $family, $p: ProductDetails::for(), $tags, $departments, $categories --}}
@use('App\Enums\ProductStatus')
@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings', 'select2/select2.min.css', 'quill/quill.snow.css', 'admin-catalog', 'admin-media'], 'js' => ['jquery/jquery.min.js', 'select2/select2.min.js', 'admin-search-select', 'quill/quill.js', 'admin-editor', 'admin-media', 'admin-catalog']])

@section('title', $family->product_family_name)
@section('page_class', 'page--detail')

@section('content')
@include('backend.partials.breadcrumbs', ['url' => route('admin.products.index'), 'label' => 'Back to products'])
<div class="detail-head" data-part="head">
  @include('backend.catalog.partials.product-head')
</div>

<div class="detail-grid">
  <div class="stack">
    <section class="card" aria-labelledby="content-title">
      <h2 class="card__title" id="content-title">Website content</h2>
      <form method="post" action="{{ route('admin.products.update', $family) }}" class="settings-form" data-catalog-form novalidate>
        @csrf
        @method('PUT')
        <x-backend.editable can="products.edit" button="Save changes">
          <div class="settings-fields">
            <x-backend.field name="product_family_name" label="Name" wide required maxlength="255" :value="$family->product_family_name" />
            <x-backend.field name="product_family_slug" label="Slug" required maxlength="255" :value="$family->product_family_slug" hint="The product’s address. Old links stop working when it changes." />
            <x-backend.status-switch name="product_family_status" :on="ProductStatus::Published->value" :off="$family->product_family_status->whenOff()->value" :value="$family->product_family_status->value" hint="Active products are published. Inactive ones are hidden from the website; a draft stays a draft." />
            <x-backend.field name="department_id" label="Department" :options="$departments" :value="$family->department_id" />
            <x-backend.field name="category_id" label="Category" :options="['' => 'No category']" :groups="$categories" :value="$family->category_id" data-by-department="department_id" />
            {{-- Only the brand it has; admin-search-select.js asks for the others while you type. --}}
            <x-backend.field name="brand_id" label="Brand" wide :options="['' => 'No brand'] + ($family->brand ? [$family->brand_id => $family->brand->brand_name] : [])" :value="$family->brand_id" :data-search-select="route('admin.brands.search')" data-noun="brand" />
            <x-backend.field name="product_family_description" label="Description" optional type="textarea" rows="6" maxlength="20000" :value="$family->product_family_description" data-rich-text />
            <x-backend.field name="product_family_tasting_notes" label="Tasting notes" optional type="textarea" rows="3" maxlength="5000" :value="$family->product_family_tasting_notes" />
            @include('backend.catalog.partials.family-details')
            <x-backend.field name="product_family_meta_title" label="SEO title" optional wide maxlength="255" :value="$family->product_family_meta_title" />
            <x-backend.field name="product_family_meta_description" label="SEO description" optional type="textarea" rows="2" maxlength="500" :value="$family->product_family_meta_description" />
          </div>
        </x-backend.editable>
      </form>
    </section>

    <section class="card card--flush" aria-labelledby="sizes-title">
      <div class="card__bar">
        <h2 class="card__title" id="sizes-title">Sizes</h2>
        <span class="chip">{{ count($p['sizes']) }}</span>
      </div>
      @forelse ($p['sizes'] as $size)
        @include('backend.catalog.partials.size')
      @empty
        <div class="empty"><strong>No sizes yet</strong><span>A product without a size can’t be ordered.</span></div>
      @endforelse
    </section>
  </div>

  <div class="stack">
    <section class="card">
      <x-backend.image-slot :owner="$family" :name="$family::IMAGE_COLLECTION" heading="h2" />
    </section>
    <section class="card" aria-labelledby="about-title">
      <h2 class="card__title" id="about-title">About this product</h2>
      <dl class="kv kv--rows">
        <div><dt>Reviews</dt><dd><x-backend.link can="reviews.view" :href="route('admin.reviews.index', ['product' => $family->product_family_id])">{{ $p['reviews'] }}@if ($p['waiting'] > 0) ({{ $p['waiting'] }} to approve)@endif</x-backend.link></dd></div>
        <div><dt>Added</dt><dd>{{ $p['added'] }}</dd></div>
        <div><dt>Last changed</dt><dd>{{ $p['changed'] }}</dd></div>
      </dl>
    </section>
    @include('backend.catalog.partials.delete-card', [
      'can' => 'products.delete', 'url' => route('admin.products.destroy', $family), 'noun' => 'product family', 'name' => $family->product_family_name,
      'blocked' => $p['blocked'], 'note' => 'The product page and all its product items are deleted.', 'confirm' => 'Delete the product family “'.$family->product_family_name.'”?', 'confirmNote' => $p['goes'],
    ])
  </div>
</div>
{{-- Who may delete the product already has the dialog, from delete-card. --}}
@cannot('products.delete')@include('backend.partials.confirm-dialog')@endcannot
@endsection
