{{-- Weddings and parties enquiry (from party-orders.html). --}}
@extends('frontend.layouts.app')

@section('title', 'Wedding and Party Drinks | Franklin\'s Wine and Spirits, Lebanon TN')

@push('meta')
  <meta name="description" content="Planning a wedding, party or company event? Tell Franklin's Wine and Spirits about it and we'll help with drinks, quantities and pickup or delivery in Lebanon, Mount Juliet and Gallatin.">
  <link rel="canonical" href="{{ url('/weddings-and-parties') }}">
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="Franklin's Wine and Spirits">
  <meta property="og:title" content="Wedding and party orders | Franklin's Wine and Spirits">
  <meta property="og:description" content="Tell us about your event and we'll help with the drinks.">
  <meta property="og:url" content="{{ url('/weddings-and-parties') }}">
@endpush

@push('scripts')
  <script src="{{ asset('assets/js/party.js') }}" defer></script>
@endpush

@push('structured-data')
  <script type="application/ld+json">
  [
    {
      "@@context": "https://schema.org",
      "@type": "BreadcrumbList",
      "itemListElement": [
        {
          "@type": "ListItem",
          "position": 1,
          "name": "Home",
          "item": "{{ url('/') }}"
        },
        {
          "@type": "ListItem",
          "position": 2,
          "name": "Weddings and parties",
          "item": "{{ url('/weddings-and-parties') }}"
        }
      ]
    },
    {
      "@@context": "https://schema.org",
      "@type": "FAQPage",
      "mainEntity": [
        {
          "@type": "Question",
          "name": "How much should I buy?",
          "acceptedAnswer": {
            "@type": "Answer",
            "text": "Tell us your guest count, how long the event runs and what you'd like to serve, and we'll suggest quantities for each drink."
          }
        },
        {
          "@type": "Question",
          "name": "Do you deliver to event venues?",
          "acceptedAnswer": {
            "@type": "Answer",
            "text": "We deliver to Lebanon, Mount Juliet and Gallatin. [Anything about venue delivery, timing or larger orders.]"
          }
        },
        {
          "@type": "Question",
          "name": "Can I pay in advance?",
          "acceptedAnswer": {
            "@type": "Answer",
            "text": "Yes. You can pay by card online, or pay at pickup or on delivery with cash or card."
          }
        }
      ]
    }
  ]
  </script>
@endpush

@section('content')
<main id="main">
  <div class="container page-head">
    <nav class="breadcrumb" aria-label="Breadcrumb">
      <ol role="list">
        <li><a href="{{ route('home') }}">Home</a></li>
        <li><span aria-current="page">Weddings and parties</span></li>
      </ol>
    </nav>
  </div>

  <section class="container party-hero" aria-labelledby="party-title">
    <div class="party-hero__text">
      <p class="party-hero__eyebrow"><svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M7 3h10c0 6-2 9-5 9s-5-3-5-9z"/><path d="M12 12v8M8 21h8"/></svg><span>Weddings, parties and events</span></p>
      <h1 class="page-title" id="party-title">Let us take care of the drinks</h1>
      <p class="lead">Planning a wedding, birthday or company event? Tell us about it and we'll help you choose the drinks, work out how much you need and have everything ready for pickup or delivery.</p>
      <div class="party-hero__actions">
        <a class="btn btn--primary btn--lg" href="#enquiry"><svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6M9 12h6M9 16h3"/></svg><span>Start your enquiry</span></a>
        <a class="btn btn--outline btn--lg" href="tel:+16157844023"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-phone"></use></svg><span>Call (615) 784-4023</span></a>
      </div>
    </div>
    <ul class="party-hero__types" role="list" aria-label="Events we help with">
      <li>Wedding or reception</li>
      <li>Rehearsal dinner</li>
      <li>Engagement party</li>
      <li>Birthday or anniversary</li>
      <li>Graduation</li>
      <li>Holiday party</li>
      <li>Company event</li>
      <li>Tailgate or game day</li>
    </ul>
  </section>

  <section class="section" aria-labelledby="how-title">
    <div class="container">
      <h2 class="section-title" id="how-title">How it works</h2>
      <ol class="how" role="list">
        <li class="how__step">
          <span class="how__icon"><svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6M9 12h6M9 16h3"/></svg></span>
          <h3 class="how__title"><span class="how__num">1.</span> Tell us about your event</h3>
          <p>Fill in the form below. It takes a few minutes, and you don't need to know exactly what you want yet.</p>
        </li>
        <li class="how__step">
          <span class="how__icon"><svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M4 5h16v11H8l-4 4z"/><path d="M8 9h8M8 12h5"/></svg></span>
          <h3 class="how__title"><span class="how__num">2.</span> Get suggestions and a quote</h3>
          <p>We reply within [RESPONSE TIME] with drink suggestions, quantities and prices. Change anything you like.</p>
        </li>
        <li class="how__step">
          <span class="how__icon"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-truck"></use></svg></span>
          <h3 class="how__title"><span class="how__num">3.</span> Pick up or we deliver</h3>
          <p>Collect your order from the store, or we deliver to Lebanon, Mount Juliet and Gallatin.</p>
        </li>
      </ol>
    </div>
  </section>

  <section class="section section--tint" id="enquiry" aria-labelledby="enquiry-title" tabindex="-1">
    <div class="container party-layout">
      <div class="party-main">
        <h2 class="section-title" id="enquiry-title">Tell us about your event</h2>
        <p class="party-main__intro">Fields marked optional can be left blank. We'll use your details only to reply about this event.</p>

        <div class="error-summary" role="alert" tabindex="-1" data-error-summary hidden>
          <h3 class="error-summary__title">Please check these details</h3>
          <ul class="error-summary__list" role="list" data-error-list></ul>
        </div>

        <form class="party-form" action="{{ url('/weddings-and-parties/enquiry') }}" method="post" novalidate data-party-form>
          {{-- Laravel: @csrf, server-side validation, rate limiting and a spam check (the hidden field below,
               plus Cloudflare Turnstile or similar if spam gets through). Email the enquiry to the store. --}}
          <div class="hp" aria-hidden="true">
            <label for="website">Leave this empty</label>
            <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
          </div>

          <section class="step" aria-labelledby="pf-you">
            <h3 class="step__title" id="pf-you"><span class="step__num" aria-hidden="true">1</span>About you</h3>
            <div class="field-grid">
        <div class="field-wrap field-wrap--half">
          <label class="field-wrap__label" for="first-name">First name</label>
          <input class="field" id="first-name" name="first-name" type="text" autocomplete="given-name" required aria-describedby="first-name-error">
          <p class="field-wrap__error" id="first-name-error" data-error-for="first-name" hidden></p>
        </div>
        <div class="field-wrap field-wrap--half">
          <label class="field-wrap__label" for="last-name">Last name</label>
          <input class="field" id="last-name" name="last-name" type="text" autocomplete="family-name" required aria-describedby="last-name-error">
          <p class="field-wrap__error" id="last-name-error" data-error-for="last-name" hidden></p>
        </div>
        <div class="field-wrap field-wrap--half">
          <label class="field-wrap__label" for="email">Email</label>
          <input class="field" id="email" name="email" type="email" autocomplete="email" required aria-describedby="email-error">
          <p class="field-wrap__error" id="email-error" data-error-for="email" hidden></p>
        </div>
        <div class="field-wrap field-wrap--half">
          <label class="field-wrap__label" for="phone">Phone</label>
          <input class="field" id="phone" name="phone" type="tel" autocomplete="tel" required aria-describedby="phone-error">
          <p class="field-wrap__error" id="phone-error" data-error-for="phone" hidden></p>
        </div>
            </div>
            <fieldset class="chips-field">
              <legend class="field-wrap__label">Best way to reach you</legend>
              <div class="chips-field__list">
                <label class="check-chip"><input type="radio" name="contact-by" value="Call" checked><span>Call</span></label>
                <label class="check-chip"><input type="radio" name="contact-by" value="Text"><span>Text</span></label>
                <label class="check-chip"><input type="radio" name="contact-by" value="Email"><span>Email</span></label>
              </div>
            </fieldset>
          </section>

          <section class="step" aria-labelledby="pf-event">
            <h3 class="step__title" id="pf-event"><span class="step__num" aria-hidden="true">2</span>Your event</h3>
            <div class="field-grid">
              <div class="field-wrap field-wrap--half">
                <label class="field-wrap__label" for="event-type">Type of event</label>
                <span class="select select--block">
                  <select id="event-type" name="event-type" required aria-describedby="event-type-error">
                    <option value="">Choose one</option>
                  <option>Wedding or reception</option>
                  <option>Rehearsal dinner</option>
                  <option>Engagement party</option>
                  <option>Birthday or anniversary</option>
                  <option>Graduation</option>
                  <option>Holiday party</option>
                  <option>Company event</option>
                  <option>Tailgate or game day</option>
                  <option>Other</option>
                  </select>
                  <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chevron-down"></use></svg>
                </span>
                <p class="field-wrap__error" id="event-type-error" data-error-for="event-type" hidden></p>
              </div>
        <div class="field-wrap field-wrap--half">
          <label class="field-wrap__label" for="event-date">Event date</label>
          <input class="field" id="event-date" name="event-date" type="date" required aria-describedby="event-date-error">
          <p class="field-wrap__error" id="event-date-error" data-error-for="event-date" hidden></p>
        </div>
        <div class="field-wrap field-wrap--half">
          <label class="field-wrap__label" for="guests">Number of guests</label>
          <input class="field" id="guests" name="guests" type="number" required inputmode="numeric" min="1" max="2000" placeholder="e.g. 120" aria-describedby="guests-error">
          <p class="field-wrap__error" id="guests-error" data-error-for="guests" hidden></p>
        </div>
              <div class="field-wrap field-wrap--half">
                <label class="field-wrap__label" for="event-hours">How long is the event? <span class="field-wrap__opt">(optional)</span></label>
                <span class="select select--block">
                  <select id="event-hours" name="event-hours">
                    <option value="">Not sure</option>
                    <option>2 hours</option>
                    <option>3 hours</option>
                    <option>4 hours</option>
                    <option>5 hours</option>
                    <option>6 hours or more</option>
                  </select>
                  <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chevron-down"></use></svg>
                </span>
              </div>
        <div class="field-wrap field-wrap--wide">
          <label class="field-wrap__label" for="venue">Venue or town <span class="field-wrap__opt">(optional)</span></label>
          <input class="field" id="venue" name="venue" type="text" autocomplete="off" aria-describedby="venue-error">
          <p class="field-wrap__error" id="venue-error" data-error-for="venue" hidden></p>
        </div>
            </div>
          </section>

          <section class="step" aria-labelledby="pf-drinks">
            <h3 class="step__title" id="pf-drinks"><span class="step__num" aria-hidden="true">3</span>Drinks</h3>
            <fieldset class="chips-field">
              <legend class="field-wrap__label">What would you like to serve? <span class="field-wrap__opt">(choose any)</span></legend>
              <div class="chips-field__list">
            <label class="check-chip"><input type="checkbox" name="drinks" value="Wine"><span>Wine</span></label>
            <label class="check-chip"><input type="checkbox" name="drinks" value="Champagne and sparkling"><span>Champagne and sparkling</span></label>
            <label class="check-chip"><input type="checkbox" name="drinks" value="Beer"><span>Beer</span></label>
            <label class="check-chip"><input type="checkbox" name="drinks" value="Spirits and cocktails"><span>Spirits and cocktails</span></label>
            <label class="check-chip"><input type="checkbox" name="drinks" value="Seltzers and ready-to-drink"><span>Seltzers and ready-to-drink</span></label>
            <label class="check-chip"><input type="checkbox" name="drinks" value="Not sure yet"><span>Not sure yet</span></label>
              </div>
            </fieldset>
            <div class="field-grid">
              <div class="field-wrap field-wrap--half">
                <label class="field-wrap__label" for="budget">Budget for drinks <span class="field-wrap__opt">(optional)</span></label>
                <span class="select select--block">
                  <select id="budget" name="budget">
                    <option value="">Choose a range</option>
                  <option>Under $250</option>
                  <option>$250 to $500</option>
                  <option>$500 to $1,000</option>
                  <option>$1,000 to $2,500</option>
                  <option>$2,500 or more</option>
                  <option>Not sure yet</option>
                  </select>
                  <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chevron-down"></use></svg>
                </span>
              </div>
              <fieldset class="chips-field field-wrap--half">
                <legend class="field-wrap__label">Pickup or delivery?</legend>
                <div class="chips-field__list">
                  <label class="check-chip"><input type="radio" name="fulfilment" value="Pickup"><span>Pickup</span></label>
                  <label class="check-chip"><input type="radio" name="fulfilment" value="Delivery"><span>Delivery</span></label>
                  <label class="check-chip"><input type="radio" name="fulfilment" value="Not sure" checked><span>Not sure</span></label>
                </div>
              </fieldset>
              <div class="field-wrap field-wrap--wide">
                <label class="field-wrap__label" for="details">Anything else? <span class="field-wrap__opt">(optional)</span></label>
                <p class="field-wrap__hint" id="details-hint">Favorite brands, a signature cocktail, a bar service you're working with, or questions for us.</p>
                <textarea class="field field--area" id="details" name="details" rows="4" aria-describedby="details-hint"></textarea>
              </div>
            </div>
          </section>

          <div class="party-submit">
            <label class="check">
              <input type="checkbox" id="age-confirm" name="age-confirm" required aria-describedby="age-confirm-error">
              <span>I'm 21 or older. The person collecting or receiving the order will show a valid photo ID.</span>
            </label>
            <p class="field-wrap__error" id="age-confirm-error" data-error-for="age-confirm" hidden></p>
            <button class="btn btn--primary btn--lg" type="submit"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-send"></use></svg><span>Send enquiry</span></button>
            <p class="party-submit__fine">Sending this doesn't place an order or commit you to anything. We'll reply with suggestions and a quote.</p>
          </div>
        </form>

        <div class="party-done panel" role="status" tabindex="-1" data-party-done hidden>
          <span class="confirm-hero__icon" aria-hidden="true"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-check"></use></svg></span>
          <div>
            <h3 class="party-done__title">Thanks, <span data-done-name>there</span>! We've got your enquiry.</h3>
            <p>We'll reply within [RESPONSE TIME] by <span data-done-via>phone</span>. If your event is soon, call us at <a href="tel:+16157844023" class="nowrap">(615) 784-4023</a>.</p>
          </div>
        </div>
      </div>

      <aside class="party-aside" aria-label="Contact and good to know">
        <div class="panel party-card">
          <h2 class="party-card__title">Prefer to talk?</h2>
          <ul class="party-card__list" role="list">
            <li><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-phone"></use></svg><a href="tel:+16157844023" class="nowrap">(615) 784-4023</a></li>
            <li><svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg><a href="mailto:events@example.com">[EVENTS EMAIL]</a></li>
            <li><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-pin"></use></svg><span>3961 Lebanon Road, Lebanon, TN</span></li>
            <li><svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg><span>Mon–Thu 9 AM–9 PM · Fri–Sat 9 AM–10 PM · Sun 10 AM–7 PM</span></li>
          </ul>
        </div>
        <div class="panel party-card">
          <h2 class="party-card__title">Good to know</h2>
          <ul class="party-card__list" role="list">
            <li><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-truck"></use></svg><span>Delivery to Lebanon, Mount Juliet and Gallatin.</span></li>
            <li><svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M6 16c.6-1.6 1.7-2.4 3-2.4s2.4.8 3 2.4M14 10h4M14 14h3"/></svg><span>21+ only. We check a valid photo ID at pickup and delivery.</span></li>
            <li><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-cash"></use></svg><span>Pay online by card, or with cash or card at pickup or delivery.</span></li>
          </ul>
        </div>
      </aside>
    </div>
  </section>

  <section class="section section--last" aria-labelledby="faq-title">
    <div class="container faq">
      <h2 class="section-title" id="faq-title">Questions</h2>
      <details class="faq__item">
        <summary class="faq__q"><span>How far ahead should I send my enquiry?</span><svg class="icon faq__chev" aria-hidden="true" focusable="false"><use href="#i-chevron-down"></use></svg></summary>
        <p class="faq__a">[How much notice you need, for example two weeks for weddings and a few days for smaller parties.]</p>
      </details>
      <details class="faq__item">
        <summary class="faq__q"><span>How much should I buy?</span><svg class="icon faq__chev" aria-hidden="true" focusable="false"><use href="#i-chevron-down"></use></svg></summary>
        <p class="faq__a">Tell us your guest count, how long the event runs and what you&#x27;d like to serve, and we&#x27;ll suggest quantities for each drink.</p>
      </details>
      <details class="faq__item">
        <summary class="faq__q"><span>Do you offer discounts on cases or large orders?</span><svg class="icon faq__chev" aria-hidden="true" focusable="false"><use href="#i-chevron-down"></use></svg></summary>
        <p class="faq__a">[Your case or volume discount, if you offer one.]</p>
      </details>
      <details class="faq__item">
        <summary class="faq__q"><span>Can I return unopened bottles after the event?</span><svg class="icon faq__chev" aria-hidden="true" focusable="false"><use href="#i-chevron-down"></use></svg></summary>
        <p class="faq__a">[Your policy on returning unopened bottles, if you allow it.]</p>
      </details>
      <details class="faq__item">
        <summary class="faq__q"><span>Do you deliver to event venues?</span><svg class="icon faq__chev" aria-hidden="true" focusable="false"><use href="#i-chevron-down"></use></svg></summary>
        <p class="faq__a">We deliver to Lebanon, Mount Juliet and Gallatin. [Anything about venue delivery, timing or larger orders.]</p>
      </details>
      <details class="faq__item">
        <summary class="faq__q"><span>Can I pay in advance?</span><svg class="icon faq__chev" aria-hidden="true" focusable="false"><use href="#i-chevron-down"></use></svg></summary>
        <p class="faq__a">Yes. You can pay by card online, or pay at pickup or on delivery with cash or card.</p>
      </details>
    </div>
  </section>
</main>
@endsection
