{{-- The website text departments and categories both have. $model, $prefix: "department" or "category" --}}
<div class="settings-fields">
  <x-backend.field :name="$prefix.'_short_description'" label="Short description" optional type="textarea" rows="2" maxlength="500" :value="$model->{$prefix.'_short_description'}" hint="Kept for later. The website doesn’t show it yet." />
  <x-backend.field :name="$prefix.'_description'" label="Description" optional type="textarea" rows="4" maxlength="20000" :value="$model->{$prefix.'_description'}" hint="Shown at the top of its shop page." />
  <x-backend.field :name="$prefix.'_meta_title'" label="SEO title" optional wide maxlength="255" :value="$model->{$prefix.'_meta_title'}" />
  <x-backend.field :name="$prefix.'_meta_description'" label="SEO description" optional type="textarea" rows="2" maxlength="500" :value="$model->{$prefix.'_meta_description'}" />
</div>
