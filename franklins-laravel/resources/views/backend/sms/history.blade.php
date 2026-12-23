@extends('backend.layouts.app', ['css' => ['admin-sms']])

@section('title', 'SMS sending history')

@section('content')
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title">SMS notifications</h1>
    <p class="page-head__meta">Every message that was sent, newest first.</p>
  </div>
</div>

@include('backend.sms.partials.tabs')

<section class="card card--table" aria-label="Sending history">
  @if ($messages->isEmpty())
    <div class="empty">
      <strong>Nothing sent yet</strong>
      <span>Messages you send to subscribers will show up here.</span>
    </div>
  @else
    <div class="table-wrap">
      <table class="table table--orders table--sms">
        <thead>
          <tr>
            <th scope="col">Date and time</th>
            <th scope="col">Message</th>
            <th scope="col">Sent by</th>
            <th scope="col">Recipients</th>
            <th scope="col">Result</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($messages as $message)
            <tr>
              <td data-label="Date and time"><a class="cell-stack" href="{{ $message['url'] }}"><span class="cell-strong">{{ $message['date'] }}</span><small>{{ $message['time'] }}</small></a></td>
              <td data-label="Message" class="col-message">
                @if ($message['subject'])<strong>{{ $message['subject'] }}</strong><br>@endif
                <span class="sms-text">{{ Str::limit($message['body'], 140) }}</span>
              </td>
              <td data-label="Sent by">{{ $message['by'] }}</td>
              <td data-label="Recipients">{{ number_format($message['total']) }}</td>
              <td data-label="Result">
                <span class="sms-pills">
                  @if ($message['sent'])<span class="pill pill--success">{{ number_format($message['sent']) }} sent</span>@endif
                  @if ($message['failed'])<span class="pill pill--danger">{{ number_format($message['failed']) }} failed</span>@endif
                  @if ($message['skipped'])<span class="pill pill--neutral">{{ number_format($message['skipped']) }} skipped</span>@endif
                  @if ($message['open'])<span class="pill pill--neutral">{{ number_format($message['open']) }} waiting</span>@endif
                </span>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif

  @include('backend.partials.pager', ['orders' => $messages, 'noun' => 'message'])
</section>
@endsection
