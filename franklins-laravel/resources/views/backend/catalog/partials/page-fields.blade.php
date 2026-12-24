{{-- The website text departments and categories both have. $model, $prefix: "department" or "category" --}}
<div class="settings-fields">
  <x-backend.field :name="$prefix.'_slug'" label="Slug" wide maxlength="100" :optional="! $model->exists" :value="$model->{$prefix.'_slug'}" spellcheck="false"
    :hint="$model->exists ? 'The address on the website. The first address it had keeps working and leads to the new one.' : 'The address on the website. Left empty, it is made from the name.'" />
  <x-backend.field :name="$prefix.'_short_description'" label="Short description" optional type="textarea" rows="2" maxlength="500" :value="$model->{$prefix.'_short_description'}" hint="Kept for later. The website doesn’t show it yet." />
  <x-backend.field :name="$prefix.'_description'" label="Description" optional type="textarea" rows="4" maxlength="20000" :value="$model->{$prefix.'_description'}" data-rich-text hint="Shown on its shop page, under the products." />
  <x-backend.field :name="$prefix.'_meta_title'" label="SEO title" optional wide maxlength="255" :value="$model->{$prefix.'_meta_title'}" />
  <x-backend.field :name="$prefix.'_meta_description'" label="SEO description" optional type="textarea" rows="2" maxlength="500" :value="$model->{$prefix.'_meta_description'}" />
</div>
