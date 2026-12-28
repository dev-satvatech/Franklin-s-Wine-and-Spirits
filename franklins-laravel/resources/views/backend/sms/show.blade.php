@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings', 'admin-sms'], 'js' => ['admin-sms']])

@section('title', 'Sent SMS')

@section('content')
@include('backend.partials.breadcrumbs', ['url' => route('admin.sms.history'), 'label' => 'Back to sending history'])
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title">SMS of {{ $heading['date'] }}, {{ $heading['time'] }}</h1>
    <p class="page-head__meta">Sent by {{ $heading['by'] }} through {{ $heading['provider'] }}</p>
  </div>
</div>

<section class="card" aria-label="Message">
  @if ($heading['subject'])<h2 class="card__title">{{ $heading['subject'] }}</h2>@endif
  <p class="note-box sms-preview">{{ $heading['body'] }}</p>
  @include('backend.sms.partials.progress')
  @if ($progress['waiting'] + $progress['sending'] > 0 && Gate::allows('sms.send'))
    <form method="post" action="{{ route('admin.sms.messages.send', $message) }}" class="settings-form__actions" data-sms-continue>
      @csrf
      <button type="submit" class="btn btn--primary">Continue sending</button>
    </form>
  @endif
</section>

<section class="card card--table" aria-label="Recipients">
  <div class="table-wrap">
    <table class="table table--orders table--sms">
      <thead>
        <tr>
          <th scope="col">Mobile number</th>
          <th scope="col">Customer</th>
          <th scope="col">Status</th>
          <th scope="col">Last change</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($recipients as $recipient)
          <tr>
            <td data-label="Mobile number"><span class="cell-num">{{ $recipient['phone'] }}</span></td>
            <td data-label="Customer">{{ $recipient['name'] ?? 'Guest' }}</td>
            <td data-label="Status">
              <span class="cell-stack cell-stack--start">
                <span class="pill pill--{{ $recipient['status']->pill() }}">{{ $recipient['status']->label() }}</span>
                @if ($recipient['error'])<small>{{ $recipient['error'] }}</small>@endif
              </span>
            </td>
            <td data-label="Last change">{{ $recipient['updated'] }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  @include('backend.partials.pager', ['orders' => $recipients, 'noun' => 'recipient'])
</section>
@endsection
