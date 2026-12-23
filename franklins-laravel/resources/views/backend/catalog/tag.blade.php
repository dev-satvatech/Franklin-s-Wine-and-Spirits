@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings', 'admin-catalog'], 'js' => ['admin-catalog']])

@section('title', $tag->product_tag_name)
@section('page_class', 'page--detail')

@section('content')
@include('backend.partials.breadcrumbs', ['url' => route('admin.tags.index'), 'label' => 'Back to tags'])
<div class="detail-head" data-part="head">
  @include('backend.catalog.partials.tag-head')
</div>

<div class="detail-grid">
  <section class="card" aria-labelledby="content-title">
    <h2 class="card__title" id="content-title">Tag</h2>
    <form method="post" action="{{ route('admin.tags.update', $tag) }}" class="settings-form" data-catalog-form novalidate>
      @csrf
      @method('PUT')
      <div class="settings-fields">
        <x-backend.field name="product_tag_name" label="Name" required maxlength="191" :value="$tag->product_tag_name" />
        <x-backend.field name="product_tag_is_active" label="Status" :options="['1' => 'Active', '0' => 'Inactive']" :value="(int) $tag->product_tag_is_active" hint="An inactive tag stays on its products but leaves the website. Tabs and collections that use it are then empty." />
        <x-backend.field name="product_tag_bg_color" label="Background colour" optional maxlength="50" placeholder="#6f42c1" :value="$tag->product_tag_bg_color" />
        <x-backend.field name="product_tag_text_color" label="Text colour" optional maxlength="50" placeholder="#ffffff" :value="$tag->product_tag_text_color" />
        <x-backend.field name="product_tag_icon" label="Icon" optional wide maxlength="255" :value="$tag->product_tag_icon" hint="The website doesn’t show the icon and the colours yet." />
      </div>
      <div class="settings-form__actions"><button type="submit" class="btn btn--primary">Save changes</button></div>
    </form>
  </section>

  <section class="card" aria-labelledby="about-title">
    <h2 class="card__title" id="about-title">With this tag</h2>
    <dl class="kv kv--rows">
      <div><dt>Products</dt><dd><a href="{{ route('admin.products.index', ['tag' => $tag->product_tag_id]) }}">{{ $products }}</a></dd></div>
      <div><dt>Slug</dt><dd>{{ $tag->product_tag_slug }}</dd></div>
    </dl>
    <p class="settings-hint">Tags are put on the sizes of a product, on the product’s page. The slug can’t be changed: the home page and collections use it.</p>
  </section>
</div>
@endsection
