{{-- One page of SMS templates. Drawn again when the search or a filter changes and after saving or deleting. $templates: SmsTemplateListing's rows. --}}
@if ($templates->isEmpty())
  <div class="empty">
    <strong>No templates here</strong>
    <span>Templates you add that match this search and these filters will show up here.</span>
  </div>
@else
  <div class="table-wrap">
    <table class="table table--orders table--sms">
      <thead>
        <tr>
          <th scope="col">Title</th>
          <th scope="col">Message</th>
          <th scope="col">Last changed</th>
          @can('sms.send')<th scope="col"><span class="sr-only">Actions</span></th>@endcan
        </tr>
      </thead>
      <tbody>
        @foreach ($templates as $template)
          <tr>
            <td data-label="Title" class="col-title"><span class="cell-strong">{{ $template['title'] }}</span></td>
            <td data-label="Message" class="col-message"><span class="sms-text">{{ $template['body'] }}</span></td>
            <td data-label="Last changed"><span class="cell-stack"><span>{{ $template['date'] }}</span><small>{{ $template['time'] }}</small></span></td>
            @can('sms.send')
            <td class="col-action">
              <div class="actions">
                <button type="button" class="btn btn--sm btn--secondary" data-template-edit="{{ $template['url'] }}" data-title="{{ $template['title'] }}" data-body="{{ $template['body'] }}" aria-label="Edit {{ $template['title'] }}">Edit</button>
                <button type="button" class="btn btn--sm btn--danger-outline" data-template-delete="{{ $template['url'] }}" data-title="{{ $template['title'] }}" aria-label="Delete {{ $template['title'] }}">Delete</button>
              </div>
            </td>
            @endcan
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endif

@include('backend.partials.pager', ['orders' => $templates, 'noun' => 'template'])
