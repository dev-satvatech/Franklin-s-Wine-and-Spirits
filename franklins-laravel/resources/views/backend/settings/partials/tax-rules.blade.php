{{-- How tax is worked out (TaxCalculator::rateFor), on the Store Settings card. --}}
<div class="note-box tax-rules">
  <div>
    <strong>How tax is calculated</strong>
    <p>Tax depends on the department each product is assigned to.</p>
    <ul>
      <li>The department has its own tax rate: that rate is used first.</li>
      <li>The department has no tax rate, or the product has no department: the store tax rate below is used.</li>
    </ul>
    <p><x-backend.link can="departments.view" :href="route('admin.departments.index')">Department tax rates</x-backend.link> are set on each department’s page.</p>
  </div>
</div>
