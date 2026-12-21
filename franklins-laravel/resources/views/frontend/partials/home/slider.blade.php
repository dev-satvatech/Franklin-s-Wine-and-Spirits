{{--
    Home page banner carousel (Phase 11): markup, styles and script in one place.
    Each slide is one image with its text built in (handover section 7). Desktop artwork 1920 x 600,
    phone artwork 800 x 960, served with <picture>; the first slide loads with fetchpriority="high"
    (its preload is in pages/home). Swiping works without JavaScript (native scroll-snap); the script
    adds the arrows, dots and keeps off-screen links out of the tab order.
    The styles go to the layout's "styles" stack, so they load in <head> with the main stylesheet.
--}}
@push('styles')
<style>
/* ---------- Hero banner carousel ---------- */
.hero { padding-top: 16px; }

.hero__frame {
  position: relative;
  overflow: hidden;
  background: #3a0e1c;
  border-radius: 14px;
  box-shadow: 0 24px 40px -30px #3a0e1c;
}

.hero__track {
  display: flex;
  overflow-x: auto;
  overscroll-behavior-x: contain;
  scroll-snap-type: x mandatory;
  scrollbar-width: none;
}

.hero__track::-webkit-scrollbar { display: none; }

.hero__slide {
  flex: 0 0 100%;
  scroll-snap-align: start;
  scroll-snap-stop: always;
}

.hero__link { display: block; }

.hero__link img { width: 100%; }

.hero__link:focus-visible { outline: 3px solid #fff; outline-offset: -6px; }

.hero__arrow {
  position: absolute;
  top: 50%;
  display: none;
  place-items: center;
  width: 48px;
  height: 48px;
  padding: 0;
  color: var(--ink);
  background: #fff;
  border: 0;
  border-radius: 50%;
  box-shadow: 0 6px 16px -6px rgb(0 0 0 / 60%);
  transform: translateY(-50%);
  transition: transform 0.2s var(--ease), background-color 0.2s;
}

.hero__arrow--prev { left: 20px; }

.hero__arrow--next { right: 20px; }

.hero__arrow:focus-visible { outline-color: #fff; outline-offset: 3px; }

@media (hover: hover) {
  .hero__arrow:hover { background: var(--brand-tint); }
}

.hero__dots {
  position: absolute;
  left: 50%;
  bottom: 8px;
  display: flex;
  gap: 2px;
  transform: translateX(-50%);
}

.hero__dot {
  display: grid;
  place-items: center;
  width: 28px;
  height: 28px;
  padding: 0;
  background: transparent;
  border: 0;
}

.hero__dot::before {
  content: "";
  width: 8px;
  height: 8px;
  background: rgb(255 255 255 / 60%);
  border-radius: var(--radius-pill);
  transition: width 0.25s var(--ease), background-color 0.25s;
}

.hero__dot[aria-current="true"]::before { width: 24px; background: #fff; }

.hero__dot:focus-visible { outline-color: #fff; outline-offset: -2px; }

/* With one slide, hide the controls */
.hero[data-single] .hero__arrow,
.hero[data-single] .hero__dots { display: none; }

@media (min-width: 640px) {
  .hero { padding-top: 28px; }
  .hero__frame { border-radius: 18px; }
  .hero__dots { bottom: 12px; }

  /* Tablets and small laptops: arrows sit in the bottom-right corner, clear of the banner text */
  .hero__arrow { top: auto; bottom: 14px; display: grid; width: 44px; height: 44px; transform: none; }
  .hero__arrow--prev { left: auto; right: 70px; }
  .hero__arrow--next { right: 16px; }
}

@media (min-width: 1200px) {
  .hero__arrow { top: 50%; bottom: auto; width: 48px; height: 48px; transform: translateY(-50%); }
  .hero__arrow--prev { left: 20px; right: auto; }
  .hero__arrow--next { right: 20px; }
}
</style>
@endpush

  {{-- Banner carousel. Each slide is one image with its text built in.
       Desktop artwork: 1920 x 600. Mobile artwork: 800 x 960. --}}
  <section class="hero" aria-roledescription="carousel" aria-label="Promotions" data-carousel>
    <h1 class="visually-hidden">Franklin's Wine and Spirits: wine, spirits and beer for pickup or delivery in Lebanon, Tennessee</h1>
    <div class="container">
      <div class="hero__frame">
        <div class="hero__track" data-carousel-track>
          <div class="hero__slide" role="group" aria-roledescription="slide" aria-label="1 of 2">
            <a class="hero__link" href="{{ url('/shop') }}">
              <picture>
                <source media="(max-width: 639px)" srcset="{{ asset('assets/img/banners/banner-1-mobile.webp') }}" width="800" height="960">
                <img src="{{ asset('assets/img/banners/banner-1-desktop.webp') }}" width="1920" height="600" fetchpriority="high" alt="Pickup or delivery, from your neighborhood bottle shop. Order online. Pay online, or pay our driver with cash or card. Shop now.">
              </picture>
            </a>
          </div>
          <div class="hero__slide" role="group" aria-roledescription="slide" aria-label="2 of 2">
            <a class="hero__link" href="{{ url('/shop?delivery=1') }}">
              <picture>
                <source media="(max-width: 639px)" srcset="{{ asset('assets/img/banners/banner-2-mobile.webp') }}" width="800" height="960">
                <img src="{{ asset('assets/img/banners/banner-2-desktop.webp') }}" width="1920" height="600" loading="lazy" alt="Local delivery: delivered to your door within the hour. Lebanon, Mount Juliet and Gallatin. $5 delivery, free over $100. Order for delivery.">
              </picture>
            </a>
          </div>
        </div>
        <button class="hero__arrow hero__arrow--prev" type="button" data-carousel-prev>
          <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chevron-left"></use></svg>
          <span class="visually-hidden">Previous banner</span>
        </button>
        <button class="hero__arrow hero__arrow--next" type="button" data-carousel-next>
          <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chevron-right"></use></svg>
          <span class="visually-hidden">Next banner</span>
        </button>
        <div class="hero__dots" data-carousel-dots>
          <button class="hero__dot" type="button" aria-current="true"><span class="visually-hidden">Show banner 1</span></button>
          <button class="hero__dot" type="button"><span class="visually-hidden">Show banner 2</span></button>
        </div>
      </div>
    </div>
  </section>
<script>
  (function () {
    'use strict';
    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    function initCarousel(root) {
      var track = root.querySelector('[data-carousel-track]');
      if (!track) return;

      var slides = Array.prototype.slice.call(track.children);
      var dots = Array.prototype.slice.call(root.querySelectorAll('[data-carousel-dots] button'));
      var prev = root.querySelector('[data-carousel-prev]');
      var next = root.querySelector('[data-carousel-next]');

      if (slides.length < 2) {
        root.setAttribute('data-single', '');
        return;
      }

      var current = 0;

      function goTo(index) {
        var count = slides.length;
        var target = (index + count) % count;
        track.scrollTo({
          left: slides[target].offsetLeft,
          behavior: reduceMotion.matches ? 'auto' : 'smooth'
        });
      }

      function update() {
        var index = Math.round(track.scrollLeft / track.clientWidth);
        index = Math.max(0, Math.min(slides.length - 1, index));
        if (index === current && dots[index] && dots[index].hasAttribute('aria-current')) return;
        current = index;
        dots.forEach(function (dot, i) {
          if (i === index) dot.setAttribute('aria-current', 'true');
          else dot.removeAttribute('aria-current');
        });
        // Keep off-screen banner links out of the tab order.
        slides.forEach(function (slide, i) {
          slide.querySelectorAll('a, button').forEach(function (el) {
            if (i === index) el.removeAttribute('tabindex');
            else el.setAttribute('tabindex', '-1');
          });
          slide.setAttribute('aria-hidden', i === index ? 'false' : 'true');
        });
      }

      var ticking = false;
      track.addEventListener('scroll', function () {
        if (ticking) return;
        ticking = true;
        window.requestAnimationFrame(function () {
          update();
          ticking = false;
        });
      }, { passive: true });

      if (prev) prev.addEventListener('click', function () { goTo(current - 1); });
      if (next) next.addEventListener('click', function () { goTo(current + 1); });
      dots.forEach(function (dot, i) {
        dot.addEventListener('click', function () { goTo(i); });
      });

      // Keep the same slide in view after a resize or rotation.
      window.addEventListener('resize', function () {
        track.scrollLeft = slides[current].offsetLeft;
      });

      current = -1;
      update();
    }

    document.querySelectorAll('[data-carousel]').forEach(initCarousel);
  })();
</script>
