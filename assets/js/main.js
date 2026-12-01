/* Al Mazaya — shared interactions */
(function () {
  'use strict';

  /* Sticky header state */
  var header = document.querySelector('.site-header');
  function onScroll() {
    header.classList.toggle('scrolled', window.scrollY > 8);
  }
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  /* Mobile nav */
  var burger = document.querySelector('.nav-burger');
  var mobileNav = document.querySelector('.mobile-nav');
  var closeBtn = document.querySelector('.mobile-nav .nav-close');
  if (burger && mobileNav) {
    function openNav() {
      mobileNav.classList.add('open');
      mobileNav.setAttribute('aria-hidden', 'false');
      document.body.style.overflow = 'hidden';
      burger.setAttribute('aria-expanded', 'true');
    }
    function closeNav() {
      mobileNav.classList.remove('open');
      mobileNav.setAttribute('aria-hidden', 'true');
      document.body.style.overflow = '';
      burger.setAttribute('aria-expanded', 'false');
    }
    burger.addEventListener('click', function () {
      if (mobileNav.classList.contains('open')) closeNav();
      else openNav();
    });
    if (closeBtn) {
      closeBtn.addEventListener('click', closeNav);
    }
    mobileNav.addEventListener('click', function (e) {
      if (e.target.closest('a')) {
        closeNav();
      }
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && mobileNav.classList.contains('open')) {
        closeNav();
        burger.focus();
      }
    });
  }

  /* Desktop dropdowns — keyboard + touch friendly */
  var dropdownItems = document.querySelectorAll('.has-dropdown');
  dropdownItems.forEach(function (item) {
    var trigger = item.querySelector(':scope > a');
    if (!trigger) return;
    trigger.addEventListener('click', function (e) {
      if (window.matchMedia('(hover: hover) and (min-width: 1101px)').matches) return;
      e.preventDefault();
      var isOpen = item.classList.toggle('open');
      trigger.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });
    item.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        item.classList.remove('open');
        trigger.setAttribute('aria-expanded', 'false');
        trigger.focus();
      }
    });
  });
  document.addEventListener('click', function (e) {
    dropdownItems.forEach(function (item) {
      if (!item.contains(e.target)) {
        item.classList.remove('open');
        var trigger = item.querySelector(':scope > a');
        if (trigger) trigger.setAttribute('aria-expanded', 'false');
      }
    });
  });

  /* Hero slider */
  var slider = document.querySelector('[data-slider]');
  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (slider) {
    var slides = slider.querySelectorAll('.hero-slide');
    var dotsWrap = slider.parentElement.querySelector('.hero-controls');
    var current = 0;
    var timer;

    if (dotsWrap) {
      slides.forEach(function (_, i) {
        var b = document.createElement('button');
        b.className = 'hero-dot' + (i === 0 ? ' current' : '');
        b.setAttribute('aria-label', 'Slide ' + (i + 1));
        b.addEventListener('click', function () { go(i); });
        dotsWrap.appendChild(b);
      });
    }
    var dots = dotsWrap ? dotsWrap.querySelectorAll('.hero-dot') : [];

    function go(i) {
      slides[current].classList.remove('current');
      if (dots[current]) dots[current].classList.remove('current');
      current = (i + slides.length) % slides.length;
      slides[current].classList.add('current');
      if (dots[current]) dots[current].classList.add('current');
      restart();
    }
    function restart() {
      clearInterval(timer);
      if (reduceMotion || slides.length < 2) return;
      timer = setInterval(function () { go(current + 1); }, 6000);
    }
    restart();
    var heroEl = slider.querySelector('.hero');
    if (heroEl) {
      heroEl.addEventListener('mouseenter', function () { clearInterval(timer); });
      heroEl.addEventListener('mouseleave', restart);
      heroEl.addEventListener('focusin', function () { clearInterval(timer); });
      heroEl.addEventListener('focusout', restart);
    }
  }

  /* Stat counters — final number stays in the HTML for no-JS */
  var counters = document.querySelectorAll('.stat-num[data-count]');
  if (counters.length && 'IntersectionObserver' in window && !reduceMotion) {
    var countIO = new IntersectionObserver(
      function (entries) {
        entries.forEach(function (entry) {
          if (!entry.isIntersecting) return;
          var el = entry.target;
          countIO.unobserve(el);
          var target = parseInt(el.getAttribute('data-count'), 10);
          if (!isFinite(target)) return;
          var start = null;
          var dur = 1100;
          function tick(ts) {
            if (!start) start = ts;
            var p = Math.min(1, (ts - start) / dur);
            var eased = 1 - Math.pow(1 - p, 3);
            el.textContent = String(Math.round(target * eased));
            if (p < 1) requestAnimationFrame(tick);
            else el.textContent = String(target);
          }
          requestAnimationFrame(tick);
        });
      },
      { threshold: 0.6 }
    );
    counters.forEach(function (el) { countIO.observe(el); });
  }

  /* Scroll reveal — all pages, per-element threshold via data-reveal */
  var revealEls = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window) {
    revealEls.forEach(function (el) {
      var ratio = parseFloat(el.getAttribute('data-reveal'));
      if (!ratio || ratio <= 0 || ratio > 1) ratio = 0.15;
      var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (en) {
          if (en.isIntersecting && en.intersectionRatio >= ratio) {
            en.target.classList.add('in-view');
            io.unobserve(en.target);
          }
        });
      }, { threshold: [ratio] });
      io.observe(el);
    });
  } else {
    revealEls.forEach(function (el) { el.classList.add('in-view'); });
  }

  /* Pillar cards — toggle open on click */
  var pillars = document.querySelectorAll('[data-pillar]');
  pillars.forEach(function (pillar) {
    pillar.addEventListener('click', function () {
      var wasActive = pillar.classList.contains('active');
      pillars.forEach(function (p) { p.classList.remove('active'); });
      if (!wasActive) pillar.classList.add('active');
    });
  });

  /* Programs carousel — prev/next under a scroll-snap track */
  var progTrack = document.getElementById('prog-track');
  if (progTrack) {
    var progCard = progTrack.querySelector('.mc-peek');
    var progStep = function () {
      var w = progCard ? progCard.offsetWidth + 18 : 250;
      return w;
    };
    window.progMove = function (dir) {
      progTrack.scrollBy({ left: dir * progStep(), behavior: 'smooth' });
    };
    progTrack.addEventListener('scroll', function () {
      var max = progTrack.scrollWidth - progTrack.clientWidth;
      var atEnd = progTrack.scrollLeft >= max - 4;
      var atStart = progTrack.scrollLeft <= 4;
      progTrack.classList.toggle('is-end', atEnd);
      progTrack.classList.toggle('is-start', atStart);
    });
  }

  /* Footer year */
  document.querySelectorAll('[data-year]').forEach(function (el) {
    el.textContent = new Date().getFullYear();
  });

  /* Timeline slides — fade & blur the slide being covered, tied to scroll progress */
  (function timelineBlur() {
    var rows = Array.prototype.slice.call(document.querySelectorAll('.hist-row'));
    if (rows.length < 2) return;

    var headerH = parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--header-h')) || 76;
    var raf = null;

    function update() {
      raf = null;
      var H = window.innerHeight - headerH;   // slide travel as the next one rises
      var range = H - headerH;
      if (range <= 0) return;

      for (var i = 0; i < rows.length - 1; i++) {
        var next = rows[i + 1].getBoundingClientRect().top;
        var p = Math.min(1, Math.max(0, (H - next) / range));
        var content = rows[i].querySelector('.hist-content');
        if (!content) continue;

        content.style.opacity = String(1 - p);
        content.style.filter = p > 0.001 ? 'blur(' + (p * 6).toFixed(2) + 'px)' : '';
        content.style.willChange = 'opacity, filter';
      }
    }

    function onScroll() {
      if (!raf) raf = requestAnimationFrame(update);
    }

    window.addEventListener('scroll', onScroll, { passive: true });
    update();
  })();
})();
