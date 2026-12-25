{{-- Every email the website sends. $groups: group and rows (EmailTemplateController::row), $settings: MailSettings --}}
@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings', 'admin-emails'], 'js' => ['admin-emails']])

@section('title', 'Emails')
@section('page_class', 'page--settings')

@section('content')
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title">Emails</h1>
    <p class="page-head__meta">Every email the website sends to customers and to the store. Change the words, or switch an email off.</p>
  </div>
</div>

@include('backend.emails.partials.tabs')
@include('backend.emails.partials.log-notice')

<section class="card card--table" aria-label="Email templates" data-email-list>
  {{-- Works in the page itself; without JavaScript the whole list shows. --}}
  <form class="filters" data-email-filters hidden>
    <div class="filters__search">
      <x-backend.icon name="search" />
      <label for="email-search" class="sr-only">Search emails</label>
      <input id="email-search" name="q" type="search" maxlength="60" placeholder="Name or when it is sent" autocomplete="off">
    </div>
    <label class="select">
      <span class="sr-only">Group</span>
      <select name="group" autocomplete="off">
        <option value="">All groups</option>
        @foreach ($groups as ['group' => $group])
          <option value="{{ $group->value }}">{{ $group->label() }}</option>
        @endforeach
      </select>
    </label>
    <label class="select">
      <span class="sr-only">Status</span>
      <select name="status" autocomplete="off">
        <option value="">On and off</option>
        <option value="on">On</option>
        <option value="off">Off</option>
        <option value="changed">Changed words</option>
      </select>
    </label>
  </form>

  <div class="table-wrap">
    <table class="table table--orders table--emails">
      <thead>
        <tr>
          <th scope="col">Email</th>
          <th scope="col">Goes to</th>
          <th scope="col">Words</th>
          <th scope="col">Last changed</th>
          <th scope="col">Sent</th>
          <th scope="col"><span class="sr-only">Actions</span></th>
        </tr>
      </thead>
      @foreach ($groups as ['group' => $group, 'rows' => $rows])
        <tbody data-group="{{ $group->value }}">
          <tr class="email-group"><th scope="rowgroup" colspan="6">{{ $group->label() }}</th></tr>
          @foreach ($rows as $row)
            @php($template = $row['template'])
            <tr data-email-row data-search="{{ mb_strtolower($template->label().' '.$template->description()) }}" data-enabled="{{ $row['enabled'] ? 'on' : 'off' }}" @if ($row['changed']) data-changed @endif>
              <td class="col-wide"><span class="cell-stack"><a class="cell-strong" href="{{ route('admin.emails.edit', $template) }}">{{ $template->label() }}</a><small>{{ $template->description() }}</small></span></td>
              <td data-label="Goes to">{{ $template->recipient() }}</td>
              <td data-label="Words"><span class="pill pill--dot {{ $row['changed'] ? 'pill--success' : 'pill--neutral' }}">{{ $row['changed'] ? 'Changed' : 'Default' }}</span></td>
              <td data-label="Last changed">@if ($row['when'])<span class="cell-stack"><span>{{ $row['when'] }}</span>@if ($row['by'])<small>{{ $row['by'] }}</small>@endif</span>@else<span aria-label="Never">—</span>@endif</td>
              <td data-label="Sent">@include('backend.emails.partials.toggle', $row)</td>
              <td class="col-action"><div class="actions"><a class="btn btn--sm btn--secondary" href="{{ route('admin.emails.edit', $template) }}">Edit<span class="sr-only"> {{ $template->label() }}</span></a></div></td>
            </tr>
          @endforeach
        </tbody>
      @endforeach
    </table>
  </div>
  <div class="empty" data-email-none hidden>
    <strong>No emails here</strong>
    <span>No email matches this search and these filters.</span>
  </div>
</section>
@include('backend.emails.partials.off-dialog')
@endsection
