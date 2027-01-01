{{-- Which tax rate the department's products have now. Drawn again after saving. --}}
@inject('tax', 'App\Services\Orders\TaxCalculator')
@php($own = $department->taxRate())
<p class="note-box"><span>
  @if ($own !== null)
    <strong>Department rate: {{ $tax::percent($own) }}.</strong> It is used instead of the store tax rate ({{ $tax->rateLabel() }}).
  @else
    <strong>Using the store tax rate: {{ $tax->rateLabel() }}.</strong> This department has no rate of its own.
  @endif
</span></p>
