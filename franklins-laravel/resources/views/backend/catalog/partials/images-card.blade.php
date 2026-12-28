{{-- The images of a department, category, tag, brand or coupon. $model, $title, $module: the first part of its permissions, "brands" --}}
<section class="card" aria-labelledby="images-title">
  <h2 class="card__title" id="images-title">{{ $title ?? 'Images' }}</h2>
  @if ($model->exists)
    @foreach ($model::imageSlots() as $slot)
      <x-backend.image-slot :owner="$model" :name="$slot->name" />
    @endforeach
    {{-- Who may delete the whole thing already has the dialog, from delete-card. --}}
    @can($module.'.edit')
      @cannot($module.'.delete')@include('backend.partials.confirm-dialog')@endcannot
    @endcan
  @else
    <p class="info__muted">You can add images after you save.</p>
  @endif
</section>
