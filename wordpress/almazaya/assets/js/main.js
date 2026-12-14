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

  /* Facilities carousel + fullscreen preview (home only) */
  (function facilities() {
    var section = document.querySelector('[data-facilities]');
    if (!section) return;

    var track = section.querySelector('[data-fac-track]');
    if (!track) return;
    var slides = Array.prototype.slice.call(track.querySelectorAll('[data-fac-open]'));
    if (!slides.length) return;

    var count = section.querySelector('[data-fac-count]');
    var bar = section.querySelector('[data-fac-bar]');
    var prevBtn = section.querySelector('[data-facrail-prev]');
    var nextBtn = section.querySelector('[data-facrail-next]');

    function pad(n) { return (n < 10 ? '0' : '') + n; }
    function gapWidth() {
      var g = parseFloat(getComputedStyle(track).columnGap || getComputedStyle(track).gap);
      return isFinite(g) ? g : 16;
    }
    function step() { return slides[0].offsetWidth + gapWidth(); }

    var raf = null;
    function refresh() {
      raf = null;
      var max = track.scrollWidth - track.clientWidth;
      var visible = Math.max(1, Math.min(
        slides.length,
        Math.round((track.clientWidth + gapWidth()) / step())
      ));
      var first = Math.min(slides.length, Math.round(track.scrollLeft / step()) + 1);
      if (count) count.textContent = pad(first) + ' / ' + pad(slides.length);
      if (prevBtn) prevBtn.disabled = track.scrollLeft <= 2;
      if (nextBtn) nextBtn.disabled = max <= 2 || track.scrollLeft >= max - 2;
      if (bar) {
        var w = Math.min(100, (visible / slides.length) * 100);
        var p = max > 0 ? track.scrollLeft / max : 0;
        bar.style.width = w + '%';
        bar.style.marginLeft = (p * (100 - w)) + '%';
      }
    }
    function onScroll() { if (!raf) raf = requestAnimationFrame(refresh); }

    track.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll);
    refresh();

    function go(dir) { track.scrollBy({ left: dir * step(), behavior: 'smooth' }); }
    if (prevBtn) prevBtn.addEventListener('click', function () { go(-1); });
    if (nextBtn) nextBtn.addEventListener('click', function () { go(1); });

    /* Fullscreen preview */
    var lb = document.querySelector('[data-fac-lightbox]');
    if (!lb) return;
    var lbImg = lb.querySelector('[data-fac-image]');
    var lbTitle = lb.querySelector('[data-fac-title]');
    var lbNote = lb.querySelector('[data-fac-note]');
    var lbCount = lb.querySelector('[data-faclb-count]');
    var lbClose = lb.querySelector('[data-fac-close]');
    var lbPrev = lb.querySelector('[data-faclb-prev]');
    var lbNext = lb.querySelector('[data-faclb-next]');
    var index = 0;
    var lastFocus = null;

    function fill(i) {
      index = (i + slides.length) % slides.length;
      var slide = slides[index];
      var img = slide.querySelector('img');
      var title = slide.querySelector('h3');
      var note = slide.querySelector('p');
      if (lbImg) {
        lbImg.src = slide.getAttribute('data-full') || (img ? img.src : '');
        lbImg.alt = img ? img.alt : '';
      }
      if (lbTitle) lbTitle.textContent = title ? title.textContent : '';
      if (lbNote) lbNote.textContent = note ? note.textContent : '';
      if (lbCount) lbCount.textContent = pad(index + 1) + ' / ' + pad(slides.length);
    }
    function openLb(i) {
      fill(i);
      lastFocus = document.activeElement;
      lb.classList.add('open');
      lb.setAttribute('aria-hidden', 'false');
      document.body.style.overflow = 'hidden';
      if (lbClose) lbClose.focus();
    }
    function closeLb() {
      lb.classList.remove('open');
      lb.setAttribute('aria-hidden', 'true');
      document.body.style.overflow = '';
      if (lastFocus && lastFocus.focus) lastFocus.focus();
    }

    slides.forEach(function (slide, i) {
      slide.addEventListener('click', function (e) {
        if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        e.preventDefault();
        openLb(i);
      });
    });

    Array.prototype.forEach.call(lb.querySelectorAll('[data-fac-close]'), function (btn) {
      btn.addEventListener('click', closeLb);
    });
    if (lbPrev) lbPrev.addEventListener('click', function () { fill(index - 1); });
    if (lbNext) lbNext.addEventListener('click', function () { fill(index + 1); });

    document.addEventListener('keydown', function (e) {
      if (!lb.classList.contains('open')) return;
      if (e.key === 'Escape') {
        closeLb();
      } else if (e.key === 'ArrowLeft') {
        fill(index - 1);
      } else if (e.key === 'ArrowRight') {
        fill(index + 1);
      } else if (e.key === 'Tab') {
        var focusables = lb.querySelectorAll('button:not(:disabled), a[href]');
        if (!focusables.length) return;
        var firstEl = focusables[0];
        var lastEl = focusables[focusables.length - 1];
        if (e.shiftKey && document.activeElement === firstEl) {
          e.preventDefault(); lastEl.focus();
        } else if (!e.shiftKey && document.activeElement === lastEl) {
          e.preventDefault(); firstEl.focus();
        }
      }
    });
  })();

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
