{{-- The images of a department, category, tag, brand or coupon. $model, $title --}}
<section class="card" aria-labelledby="images-title">
  <h2 class="card__title" id="images-title">{{ $title ?? 'Images' }}</h2>
  @if ($model->exists)
    @foreach ($model::imageSlots() as $slot)
      <x-backend.image-slot :owner="$model" :name="$slot->name" />
    @endforeach
    @cannot('delete-catalog')@include('backend.partials.confirm-dialog')@endcannot
  @else
    <p class="info__muted">You can add images after you save.</p>
  @endif
</section>
