{{-- What counts for all events. $settings: EventSettings --}}
@use('App\Services\Events\EventSettings')
@extends('backend.layouts.app', ['css' => ['admin-order', 'admin-settings', 'admin-catalog', 'admin-events'], 'js' => ['admin-catalog']])

@section('title', 'Tastings & Events settings')

@section('content')
<div class="page-head">
  <div class="page-head__text">
    <h1 class="page-head__title">Tastings &amp; Events</h1>
    <p class="page-head__meta">What counts for all events.</p>
  </div>
</div>

<section class="card card--table" aria-label="Event settings">
  @include('backend.events.partials.tabs', ['tab' => 'settings'])
  <form method="post" action="{{ route('admin.events.settings.update') }}" class="settings-form event-settings" data-catalog-form novalidate>
    @csrf
    @method('PUT')
    <x-backend.status-switch :name="EventSettings::RSVP" label="Booking on the website" yes="On" no="Off" :value="(int) $settings->rsvpEnabled()" hint="Off hides every booking form and the booking filter at once. Bookings you already have are kept. When it is on, each event still has its own switch." />
    <x-backend.status-switch :name="EventSettings::CANCEL" label="Bookings Cancellable" yes="On" no="Off" :value="(int) $settings->cancelEnabled()" hint="On lets customers cancel with the link in their confirmation email. Staff can always cancel a booking on the event’s page." />
    <div class="event-settings__deadline">
      <x-backend.field :name="EventSettings::CANCEL_DAYS" label="Cancellation deadline (days before the event)" type="number" inputmode="numeric" min="0" :max="EventSettings::MAX_CANCEL_DAYS" step="1" :value="$settings->cancelDays()" hint="Counted back from the event’s start time. With 2, an event on Friday at 6 PM can be cancelled until Wednesday at 6 PM. 0 means until it starts." />
    </div>
    <x-backend.field :name="EventSettings::INTRO" label="Intro text" optional type="textarea" rows="2" :maxlength="EventSettings::INTRO_MAX" :value="$settings->savedIntro()" :hint="'Under the title of the events page and in the home page’s events section. Say how often there are tastings and whether they are free. Empty: “'.EventSettings::DEFAULT_INTRO.'”'" />
    <div class="settings-form__actions"><button type="submit" class="btn btn--primary">Save changes</button></div>
  </form>
</section>
@endsection
