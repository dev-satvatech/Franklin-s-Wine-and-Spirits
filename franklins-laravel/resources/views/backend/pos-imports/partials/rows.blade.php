{{-- All rows, or the first X to try it out. $limit: the number chosen, or null for all --}}
@php($first = old('rows', $limit === null ? 'all' : 'first') === 'first')
<fieldset class="choices" data-row-choice>
  <legend>Rows to import</legend>
  <label class="choice">
    <input type="radio" name="rows" value="all" @checked(! $first)>
    <span><strong>All rows</strong><small>Use this for the regular import. Items that are missing from two full files in a row become inactive.</small></span>
  </label>
  <label class="choice">
    <input type="radio" name="rows" value="first" @checked($first)>
    <span><strong>First rows only</strong><small>To try it out. Items further down the file are left alone.</small></span>
  </label>
  <label class="edit-field pos-limit" data-limit @if (! $first) hidden @endif>
    <span>How many rows</span>
    <input type="number" name="limit" min="1" max="1000000" step="1" inputmode="numeric" value="{{ old('limit', $limit ?? 10) }}">
  </label>
</fieldset>
