{{-- The box belongs to the "next step" form: an order can only be completed with it ticked. --}}
@php($handover = $o['next'] === \App\Enums\OrderStatus::Completed)
<section @class(['card id-card', 'is-verified' => $o['idChecked']]) id="id-check" aria-labelledby="id-title">
  <div class="id-card__head">
    <x-backend.icon name="shield" />
    <h2 class="card__title" id="id-title">Age verification</h2>
  </div>
  @if ($o['idChecked'])
    <p class="id-card__text">Valid 21+ ID checked: {{ $o['idChecked'] }}</p>
  @else
    <p class="id-card__text">Check a valid 21+ photo ID {{ $o['delivery'] ? 'at the door' : 'at pickup' }} before handing over the order. The order can’t be completed until this is ticked.</p>
    <label class="id-card__check" @unless ($handover) title="You can tick this when the order is handed over" @endunless>
      <input type="checkbox" name="id_checked" value="1" form="next-step" data-id-check @if ($handover) required @else disabled @endif>
      Valid 21+ ID checked
    </label>
    @if ($handover && $o['payment']['state'] === 'Due')
      <p class="id-card__text">Collect {{ $o['total'] }} too: completing the order marks it as paid.</p>
    @endif
  @endif
</section>
