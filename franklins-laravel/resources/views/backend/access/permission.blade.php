{{-- One permission. $roles: that have it, $modules: the names of the modules there are --}}
@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings', 'admin-catalog', 'admin-roles'], 'js' => ['admin-catalog']])

@php($new = ! $permission->exists)
@section('title', $new ? 'Add permission' : $permission->label)
@section('page_class', 'page--detail')

@section('content')
@include('backend.partials.breadcrumbs', ['url' => route('admin.permissions.index'), 'label' => 'Back to permissions'])
<div class="detail-head" data-part="head">
  @includeWhen($new, 'backend.catalog.partials.new-head', ['title' => 'Add permission', 'meta' => 'For something the website will check later.'])
  @includeUnless($new, 'backend.access.partials.permission-head')
</div>

<div class="detail-grid">
  <section class="card" aria-labelledby="content-title">
    <h2 class="card__title" id="content-title">Permission</h2>
    @unless ($permission->is_built_in)
      <p class="permission-note"><strong>A custom permission is only a label.</strong> You can give it to roles, but it allows and blocks nothing until a developer makes the website check it.</p>
    @endunless
    <form method="post" action="{{ $new ? route('admin.permissions.store') : route('admin.permissions.update', $permission) }}" class="settings-form" @if ($new) data-once @else data-catalog-form @endif novalidate>
      @csrf
      @unless ($new) @method('PUT') @endunless
      <x-backend.editable can="access.manage-permissions" :button="$new ? 'Add permission' : 'Save changes'">
        <div class="settings-fields">
          <x-backend.field name="label" label="Name" required wide maxlength="150" :value="$permission->label" hint="What someone may do, such as Redeem gift cards." />
          @if ($new)
            <x-backend.field name="module" label="Module" required maxlength="50" list="modules" hint="Choose one, or type a new one." />
            <x-backend.field name="key" label="Key" required maxlength="100" data-slug-from="label" hint="For the code, after the module. Made from the name. It can’t be changed later." />
            <datalist id="modules">@foreach ($modules as $module)<option value="{{ $module }}"></option>@endforeach</datalist>
          @endif
          <x-backend.field name="description" label="Description" type="textarea" optional maxlength="500" :value="$permission->description" :placeholder="$permission->about()" />
        </div>
        @error('name')<p class="edit-field__error" role="alert">{{ $message }}</p>@enderror
      </x-backend.editable>
    </form>
  </section>

  @unless ($new)
    <div class="stack">
      <section class="card" aria-labelledby="about-title">
        <h2 class="card__title" id="about-title">Roles that have it</h2>
        <p class="role-pills">
          <span class="pill pill--neutral">Super Admin (always)</span>
          @foreach ($roles->reject->isSuperAdmin() as $role)<a class="pill pill--info" href="{{ route('admin.roles.show', $role) }}">{{ $role->label }}</a>@endforeach
        </p>
        <dl class="kv kv--rows"><div><dt>Name in the code</dt><dd>{{ $permission->name }}</dd></div></dl>
        <p class="settings-hint">Give it to a role, or take it away, on the Permissions tab or the role’s page.</p>
      </section>
      @unless ($permission->is_built_in)
        @include('backend.catalog.partials.delete-card', [
          'can' => 'access.manage-permissions', 'url' => route('admin.permissions.destroy', $permission), 'noun' => 'permission', 'name' => $permission->label, 'blocked' => null,
          'note' => $roles->isEmpty() ? 'No role has it.' : 'It comes off '.$roles->count().' '.Str::plural('role', $roles->count()).'.',
        ])
      @endunless
    </div>
  @endunless
</div>
@endsection
