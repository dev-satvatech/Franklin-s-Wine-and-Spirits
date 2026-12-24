@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings', 'admin-catalog', 'admin-media'], 'js' => ['admin-media', 'admin-catalog']])

@php($new = ! $tag->exists)
@section('title', $new ? 'Add tag' : $tag->product_tag_name)
@section('page_class', 'page--detail')

@section('content')
@include('backend.partials.breadcrumbs', ['url' => route('admin.tags.index'), 'label' => 'Back to tags'])
<div class="detail-head" data-part="head">
  @includeWhen($new, 'backend.catalog.partials.new-head', ['title' => 'Add tag', 'meta' => 'A label you can put on the sizes of products.'])
  @includeUnless($new, 'backend.catalog.partials.tag-head')
</div>

<div class="detail-grid">
  <section class="card" aria-labelledby="content-title">
    <h2 class="card__title" id="content-title">Tag</h2>
    <form method="post" action="{{ $new ? route('admin.tags.store') : route('admin.tags.update', $tag) }}" class="settings-form" data-tag-form @if ($new) data-once @else data-catalog-form @endif novalidate>
      @csrf
      @unless ($new) @method('PUT') @endunless
      <div class="settings-fields">
        <x-backend.field name="product_tag_name" label="Name" required maxlength="191" :value="$tag->product_tag_name" />
        <x-backend.field name="product_tag_slug" label="Slug" :optional="$new" :required="! $new" maxlength="100" :value="$tag->product_tag_slug" :hint="$new ? 'Made from the name. You can change it.' : 'Lowercase letters, numbers and hyphens. Changing the name doesn’t change it.'" />
        <div class="edit-field edit-field--wide">
          <span class="edit-field__caption" id="status-label">Status</span>
          <input type="hidden" name="product_tag_is_active" value="0">
          <label class="switch switch--status" for="product_tag_is_active">
            <span class="switch__on" aria-hidden="true">Active</span><span class="switch__off" aria-hidden="true">Inactive</span>
            <input id="product_tag_is_active" name="product_tag_is_active" type="checkbox" role="switch" value="1" class="sr-only" aria-labelledby="status-label tag-active" aria-describedby="status-hint" @checked(old('product_tag_is_active', $tag->product_tag_is_active))>
            <span class="switch__track" aria-hidden="true"></span>
            <span class="sr-only" id="tag-active">active</span>
          </label>
          <span class="settings-hint" id="status-hint">An inactive tag stays on its products but can’t be put on more of them, and leaves the website. Tabs and collections that use it are then empty.</span>
          <span class="edit-field__error" data-error="product_tag_is_active">{{ $errors->first('product_tag_is_active') }}</span>
        </div>
        <x-backend.colour-field name="product_tag_bg_color" label="Background colour" :value="$tag->product_tag_bg_color" />
        <x-backend.colour-field name="product_tag_text_color" label="Text colour" :value="$tag->product_tag_text_color" />
        <div class="edit-field edit-field--wide">
          <span class="edit-field__caption">Preview</span>
          <span><span class="tag-label" style="{{ $tag->badgeStyle() }}" data-tag-preview>{{ $tag->product_tag_name ?: 'New tag' }}</span></span>
          <span class="settings-hint" role="status" data-tag-contrast></span>
        </div>
        <x-backend.field name="product_tag_icon" label="Icon" optional wide maxlength="255" :value="$tag->product_tag_icon" hint="Kept for the website, which doesn’t show tags on products yet." />
      </div>
      <div class="settings-form__actions"><button type="submit" class="btn btn--primary">{{ $new ? 'Add tag' : 'Save changes' }}</button></div>
    </form>
  </section>

  <div class="stack">
  @include('backend.catalog.partials.images-card', ['model' => $tag, 'title' => 'Icon'])
  @unless ($new)
  <section class="card" aria-labelledby="about-title">
    <h2 class="card__title" id="about-title">With this tag</h2>
    <dl class="kv kv--rows">
      <div><dt>Products</dt><dd><a href="{{ route('admin.products.index', ['tag' => $tag->product_tag_id]) }}">{{ $products }}</a></dd></div>
      <div><dt>Fixed key</dt><dd>{{ $tag->product_tag_key }}</dd></div>
    </dl>
    <p class="settings-hint">Tags are put on the sizes of a product, on the product’s page. The home page and collections find it by its key, so they keep working when you change the slug.</p>
  </section>
  @include('backend.catalog.partials.delete-card', [
    'url' => route('admin.tags.destroy', $tag), 'noun' => 'tag', 'name' => $tag->product_tag_name,
    'blocked' => $tag->isBuiltIn() ? 'It can’t be deleted: a tab of the home page shows the products with this tag. Set it to Inactive to hide it.' : null,
    'note' => $products > 0 ? 'It comes off '.$products.' '.Str::plural('product', $products).'. The products stay.' : 'No product has it.',
  ])
  @endunless
  </div>
</div>
@endsection
