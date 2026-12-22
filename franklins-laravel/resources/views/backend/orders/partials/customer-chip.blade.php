{{-- "Customer: Sam Hill ×", when the list shows one customer's orders. --}}
@if ($filters->customer > 0)
  <span class="filter-chip">
    Customer: {{ $customer?->fullName() ?? 'not found' }}
    <a href="{{ route('admin.orders.index', array_diff_key($filters->tabQuery($filters->status), ['customer' => 1])) }}" aria-label="Show orders of all customers">×</a>
  </span>
@endif
