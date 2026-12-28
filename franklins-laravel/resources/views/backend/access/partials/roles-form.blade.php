{{--
  The roles of an account, to tick. $person and RoleAssigner::form(): $roles: all but Customer, $has and $givable: names,
  $refusal: why nothing can be changed, or null, $notReady: why a role can't be given yet, or null
--}}
@php
  $has = $errors->has('roles*') ? array_values(array_unique([...(array) old('roles', []), ...array_diff($has, $givable)])) : $has;
  $canSave = $givable && (! $notReady || $has);
  $why = Gate::allows('access.assign-roles') ? $refusal ?? $notReady : null;
@endphp
@if ($why)
  <p class="permission-note">{{ $why }}</p>
@elseif (count($givable) < $roles->count() && $givable)
  <p class="settings-text">Roles that may do more than you may are grey. They stay as they are.</p>
@endif
<{{ $canSave ? 'form' : 'div' }} class="settings-form" @if ($canSave) method="post" action="{{ route('admin.staff.update', $person) }}" data-catalog-form novalidate @endif>
  @if ($canSave)
    @csrf
    @method('PUT')
  @endif
  <fieldset class="role-choices">
    <legend class="sr-only">Roles of {{ $person->fullName() }}</legend>
    @foreach ($roles as $role)
      @php($ticked = in_array($role->name, $has, true))
      <label class="role-choice">
        <input type="checkbox" name="roles[]" value="{{ $role->name }}" autocomplete="off" @checked($ticked) @disabled(! in_array($role->name, $givable, true) || ($notReady && ! $ticked))>
        <span><strong>{{ $role->label }}</strong>@if ($role->description)<small>{{ $role->description }}</small>@endif<small>{{ $role->isSuperAdmin() ? 'All permissions' : $role->permissions_count.' '.Str::plural('permission', $role->permissions_count) }}</small></span>
      </label>
    @endforeach
  </fieldset>
  <p class="edit-field__error" data-error="roles">{{ $errors->first('roles') }}</p>
  @if ($canSave)
    <div class="settings-form__actions"><button type="submit" class="btn btn--primary">Save roles</button></div>
  @endif
</{{ $canSave ? 'form' : 'div' }}>
