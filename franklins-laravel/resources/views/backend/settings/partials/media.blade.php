{{-- The folders with uploaded images. $media: MediaLibrary. admin-settings.js runs the button in steps and shows how far it is. --}}
@use('Illuminate\Support\Number')
@php($usage = $media->usage())
<h2 class="card__title" id="media-title" tabindex="-1">Media Library</h2>
<p class="settings-text">Every upload is kept in the folder of its use. The same image uploaded twice is stored once, and a file is only deleted when nothing uses it any more.</p>
<div class="table-wrap">
  <table class="media-usage">
    <thead><tr><th scope="col">Folder</th><th scope="col">Images</th><th scope="col">Size</th></tr></thead>
    <tbody>
      @foreach ($usage['rows'] as $row)
        <tr><th scope="row">{{ $row['label'] }}<br><code>{{ $row['directory'] }}</code></th><td>{{ number_format($row['images']) }}</td><td>{{ $row['images'] ? Number::fileSize($row['bytes'], maxPrecision: 1) : '—' }}</td></tr>
      @endforeach
    </tbody>
    <tfoot><tr><th scope="row">Together, without the smaller copies</th><td>{{ number_format($usage['images']) }}</td><td>{{ Number::fileSize($usage['bytes'], maxPrecision: 1) }}</td></tr></tfoot>
  </table>
</div>
<form method="post" action="{{ route('admin.settings.media.update') }}" class="settings-side-form" data-media-update>
  @csrf
  <input type="hidden" name="after" value="{{ (int) request()->query('media_after') }}">
  <button type="submit" class="btn btn--secondary btn--block" @disabled($usage['images'] === 0)>{{ request()->query('media_after') ? 'Continue updating images' : 'Update existing images' }}</button>
  <progress class="media-progress" value="0" max="{{ $usage['images'] }}" aria-label="Images updated" data-media-progress hidden></progress>
  <span class="settings-hint" role="status" data-media-status>Makes the smaller copies again after you change the media settings. Uploads themselves don’t change.</span>
</form>
