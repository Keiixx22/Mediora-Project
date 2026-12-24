// Progressive enhancement. Controls, live queue data and validation messages
// remain usable while the animation bundle loads or if it is unavailable.
(() => {
  const { gsap, ScrollTrigger } = window;
  if (!gsap || !ScrollTrigger) return;
  gsap.registerPlugin(ScrollTrigger);
  const media = gsap.matchMedia();

  media.add('(prefers-reduced-motion: no-preference)', () => {
    const find = selector => document.querySelector(selector);
    const all = selector => [...document.querySelectorAll(selector)];
    const cleanups = [];
    const on = (target, type, fn, opts) => {
      if (!target) return;
      target.addEventListener(type, fn, opts);
      cleanups.push(() => target.removeEventListener(type, fn, opts));
    };
    const isShown = el => Boolean(el.offsetWidth || el.offsetHeight || el.getClientRects().length);

    // --- Site-wide parallax -----------------------------------------------
    // A fixed ambient backdrop drifts with the pointer and moves slower than
    // the scrolling content. The rAF loop is event-driven and stops as soon as
    // the values settle, so idle pages cost nothing.
    const parallaxOrbs = all('.ambient-orb');
    if (parallaxOrbs.length) {
      const items = parallaxOrbs.map((el, i) => ({
        el, depth: parseFloat(el.dataset.depth) || .6, phase: i * 2.1,
      }));
      const fine = matchMedia('(hover: hover) and (pointer: fine)');
      const clampUnit = value => Math.min(1, Math.max(-1, value));
      let targetX = 0, targetY = 0, curX = 0, curY = 0;
      let targetScroll = scrollY, curScroll = scrollY, parallaxFrame = 0;
      const maxScroll = () => Math.max(1, document.documentElement.scrollHeight - innerHeight);
      const paintParallax = () => {
        parallaxFrame = 0;
        curX += (targetX - curX) * .085;
        curY += (targetY - curY) * .085;
        curScroll += (targetScroll - curScroll) * .1;
        const progress = clampUnit(curScroll / maxScroll() * 2 - 1);
        for (const { el, depth, phase } of items) {
          const x = curX * depth * 42 + Math.sin(progress * 2.4 + phase) * 9 * depth;
          const y = curY * depth * 30 - progress * 58 * depth;
          el.style.transform = `translate3d(${x.toFixed(2)}px, ${y.toFixed(2)}px, 0)`;
        }
        const settled = Math.abs(targetX - curX) < .002 && Math.abs(targetY - curY) < .002
          && Math.abs(targetScroll - curScroll) < .5;
        if (!settled) parallaxFrame = requestAnimationFrame(paintParallax);
      };
      const kickParallax = () => {
        if (!parallaxFrame) parallaxFrame = requestAnimationFrame(paintParallax);
      };
      const onParallaxPointer = event => {
        targetX = clampUnit(event.clientX / innerWidth * 2 - 1);
        targetY = clampUnit(event.clientY / innerHeight * 2 - 1);
        kickParallax();
      };
      const onParallaxScroll = () => {
        targetScroll = scrollY;
        kickParallax();
      };
      if (fine.matches) on(window, 'pointermove', onParallaxPointer, { passive: true });
      on(window, 'scroll', onParallaxScroll, { passive: true });
      on(window, 'resize', kickParallax, { passive: true });
      cleanups.push(() => {
        cancelAnimationFrame(parallaxFrame);
        items.forEach(({ el }) => { el.style.transform = ''; });
      });
      paintParallax();
    }

    // Scroll-linked drift for decorative pieces marked with data-parallax.
    // The value is the fraction of the viewport height travelled in each
    // direction across the whole section, so it stays subtle at any size.
    for (const el of all('[data-parallax]')) {
      const speed = parseFloat(el.dataset.parallax) || .08;
      const axis = el.dataset.parallaxAxis === 'x' ? 'x' : 'y';
      const trigger = el.closest('section, footer, dialog') || el.parentElement || el;
      const distance = () => Math.min(150, innerHeight * speed);
      gsap.fromTo(el, { [axis]: () => distance() }, {
        [axis]: () => -distance(), ease: 'none',
        scrollTrigger: {
          trigger, start: 'top bottom', end: 'bottom top', scrub: .4,
          invalidateOnRefresh: true,
        },
      });
    }

    // --- First-visit page loader -------------------------------------------
    // Shown once per tab session by the inline script in the preloader partial.
    // GSAP plays the wordmark, heartbeat line and progress bar over ~3.5s,
    // then lifts the curtain to reveal the page.
    const preloader = find('#mediora-preloader');
    const splash = Boolean(preloader && !preloader.hidden);
    if (splash) {
      preloader.style.animation = 'none'; // GSAP owns the animation from here.
      cleanups.push(() => { if (preloader.isConnected) preloader.remove(); });
      const inner = preloader.querySelector('.preloader-inner');
      const word = preloader.querySelector('.preloader-word');
      const pulse = preloader.querySelector('.preloader-pulse path');
      const fill = preloader.querySelector('.preloader-fill');
      const label = preloader.querySelector('.preloader-label');
      const loaderTl = gsap.timeline({
        defaults: { ease: 'power3.out' },
        onComplete: () => preloader.remove(),
      });
      if (word) {
        loaderTl.from(word, { y: 22, opacity: 0, scale: .94, duration: .7, clearProps: 'transform' }, 0)
          .to(word, { scale: 1.025, duration: 2.2, ease: 'sine.inOut' }, .7);
      }
      if (pulse) {
        const length = pulse.getTotalLength ? pulse.getTotalLength() : 400;
        loaderTl.fromTo(pulse, { strokeDasharray: length, strokeDashoffset: length }, {
          strokeDashoffset: 0, duration: 1.7, ease: 'power1.inOut',
        }, .15);
      }
      if (fill) loaderTl.to(fill, { scaleX: 1, duration: 2.75, ease: 'power1.inOut' }, .15);
      if (label) loaderTl.from(label, { y: 8, opacity: 0, duration: .5 }, .35);
      if (inner) loaderTl.to(inner, { y: -20, opacity: 0, duration: .4, ease: 'power2.in' }, 2.9);
      loaderTl.to(preloader, { yPercent: -100, duration: .85, ease: 'power3.inOut' }, 3);
    }

    // Start each reveal when it enters the viewport. No pre-hidden elements
    // that can strand a keyboard user, a restored tab or a deep link.
    function reveal(selector, options = {}) {
      const {
        distance = 18, opacity = .42, duration = .55, stagger = .055,
        scale, batchMax = 5, ease = 'power3.out',
      } = options;
      const targets = all(selector).filter(isShown);
      if (!targets.length) return;
      ScrollTrigger.batch(targets, {
        start: 'top 96%',
        once: true,
        interval: .065,
        batchMax,
        onEnter: elements => {
          const visible = elements.filter(el => isShown(el) && el.getBoundingClientRect().bottom > 0 && !el.contains(document.activeElement));
          if (!visible.length) return;
          const from = { y: distance, opacity, stagger, duration, ease, overwrite: 'auto', clearProps: 'transform,opacity' };
          if (scale) from.scale = scale;
          gsap.from(visible, from);
        },
      });
    }

    // Subtle pointer/focus lift for pill buttons (the landing hero buttons keep
    // their CSS hover transform so they are intentionally not included here).
    function lift(selector) {
      if (!matchMedia('(hover: hover) and (pointer: fine)').matches) return;
      for (const el of all(selector)) {
        const to = gsap.quickTo(el, 'y', { duration: .22, ease: 'power2.out' });
        on(el, 'pointerenter', () => to(-2));
        on(el, 'pointerleave', () => to(0));
        on(el, 'focus', () => to(-2));
        on(el, 'blur', () => to(0));
      }
    }

    // Count metric numbers up from zero, preserving prefix, suffix and separators
    // ("Rp 1.234.567", "12.5%", "32m", "1,234").
    function countUp(el) {
      if (el.dataset.counted) return;
      const raw = el.textContent.trim();
      const match = raw.match(/^([^\d-]*)(-?[\d.,]+)(.*)$/);
      if (!match) return;
      const [, prefix, numStr, suffix] = match;
      const lastDot = numStr.lastIndexOf('.');
      const lastComma = numStr.lastIndexOf(',');
      const lastSep = Math.max(lastDot, lastComma);
      const tail = lastSep >= 0 ? numStr.slice(lastSep + 1) : '';
      const hasBoth = lastDot >= 0 && lastComma >= 0;
      const isDecimal = hasBoth || (lastSep >= 0 && tail.length > 0 && tail.length !== 3)
        || (/%/.test(suffix) && lastSep >= 0);
      let normalized;
      if (hasBoth) {
        normalized = lastComma > lastDot ? numStr.replace(/\./g, '').replace(',', '.') : numStr.replace(/,/g, '');
      } else if (isDecimal) {
        normalized = numStr.replace(',', '.');
      } else {
        normalized = numStr.replace(/[.,]/g, '');
      }
      const target = parseFloat(normalized);
      if (!Number.isFinite(target) || target === 0) return;
      el.dataset.counted = '1';
      const decimals = isDecimal ? Math.min(2, (normalized.split('.')[1] || '').length) : 0;
      const decSep = numStr.includes(',') && !numStr.includes('.') ? ',' : '.';
      const grouping = isDecimal ? 'none'
        : (numStr.includes('.') && tail.length === 3) ? 'dot'
        : numStr.includes(',') ? 'comma' : 'none';
      const format = value => {
        if (isDecimal) return value.toFixed(decimals).replace('.', decSep);
        const rounded = Math.round(value);
        if (grouping === 'dot') return rounded.toLocaleString('id-ID');
        if (grouping === 'comma') return rounded.toLocaleString('en-US');
        return String(rounded);
      };
      const proxy = { v: 0 };
      el.textContent = prefix + format(0) + suffix;
      gsap.to(proxy, {
        v: target, duration: 1.1, ease: 'power2.out',
        onUpdate: () => { el.textContent = prefix + format(proxy.v) + suffix; },
        onComplete: () => { el.textContent = raw; },
      });
    }

    // --- Landing page -------------------------------------------------------
    if (find('.landing')) {
      const delay = splash ? 3.18 : .05;

      // Hero + header entrance, timed so the copy rises smoothly while the
      // splash curtain is still lifting and settles well after it has left.
      if (!location.hash && scrollY < 10 && !find('#login-modal[open]')) {
        const heroWords = all('.hero-copy h1 .hero-word');
        const heroTl = gsap.timeline({ delay, defaults: { ease: 'power3.out' } });
        heroTl
          .from('.site-header .topbar > *', {
            y: -18, opacity: 0, duration: 1, stagger: .08, clearProps: 'transform,opacity',
          }, 0)
          .from('.hero-copy .eyebrow', {
            y: 16, opacity: 0, duration: .9, clearProps: 'transform,opacity',
          }, .08);
        if (heroWords.length) {
          heroTl.from(heroWords, {
            yPercent: 118, opacity: 0, duration: 1.15, stagger: .085, ease: 'power4.out',
            clearProps: 'transform,opacity',
          }, .16);
        } else {
          heroTl.from('.hero-copy h1', {
            y: 40, opacity: 0, duration: 1.3, ease: 'power4.out', clearProps: 'transform,opacity',
          }, .16);
        }
        heroTl
          .from('.hero-copy .intro-text', {
            y: 26, opacity: 0, duration: 1.05, ease: 'power3.out', clearProps: 'transform,opacity',
          }, .62)
          .from('.hero-copy .actions .action', {
            y: 24, opacity: 0, duration: .95, stagger: .12, clearProps: 'transform,opacity',
          }, .82)
          .from('.tour-controls', {
            y: 16, opacity: 0, duration: .9, clearProps: 'transform,opacity',
          }, 1.02);
      }

      // Ambient motion for the static hero backdrop and scroll cue.
      const cueIcon = find('.scroll-cue .icon');
      if (cueIcon) gsap.to(cueIcon, { y: 5, duration: .85, repeat: -1, yoyo: true, ease: 'sine.inOut' });
      const orbit = find('.orbit');
      if (orbit) gsap.to(orbit, { rotate: 360, duration: 120, repeat: -1, ease: 'none' });
      const campus = find('.campus');
      if (campus) gsap.to(campus, { y: -10, duration: 3.4, repeat: -1, yoyo: true, ease: 'sine.inOut' });
      const campusShadow = find('.campus-shadow');
      if (campusShadow) gsap.to(campusShadow, { scale: .94, opacity: .8, duration: 3.4, repeat: -1, yoyo: true, ease: 'sine.inOut' });

      // Pointer parallax on the layered hero backdrop. The campus keeps its
      // vertical float, so the pointer only nudges it sideways.
      if (matchMedia('(hover: hover) and (pointer: fine)').matches) {
        const orbitX = orbit && gsap.quickTo(orbit, 'x', { duration: .9, ease: 'power2.out' });
        const orbitY = orbit && gsap.quickTo(orbit, 'y', { duration: .9, ease: 'power2.out' });
        const campusX = campus && gsap.quickTo(campus, 'x', { duration: 1.1, ease: 'power2.out' });
        const shadowX = campusShadow && gsap.quickTo(campusShadow, 'x', { duration: 1, ease: 'power2.out' });
        const shadowY = campusShadow && gsap.quickTo(campusShadow, 'y', { duration: 1, ease: 'power2.out' });
        on(window, 'pointermove', event => {
          const nx = event.clientX / innerWidth - .5;
          const ny = event.clientY / innerHeight - .5;
          if (orbitX) { orbitX(nx * 30); orbitY(ny * 22); }
          if (campusX) campusX(nx * 16);
          if (shadowX) { shadowX(nx * 26); shadowY(ny * 16); }
        }, { passive: true });
      }

      // Continuous accents on the side copy: heartbeat icon and accent shimmer.
      const pulseIcon = find('.hero-copy .eyebrow .icon');
      if (pulseIcon) {
        gsap.to(pulseIcon, {
          scaleX: 1.15, opacity: .65, transformOrigin: 'left center',
          duration: 1.1, repeat: -1, yoyo: true, ease: 'sine.inOut',
        });
      }
      const accentWords = all('.hero-copy em .hero-word');
      if (accentWords.length) {
        gsap.to(accentWords, {
          color: '#2fc7b8', duration: 1.8, repeat: -1, yoyo: true,
          stagger: { each: .3, from: 'start' }, ease: 'sine.inOut',
        });
      }

      reveal('.directory-top > *, .departments', { distance: 24, opacity: 0, duration: .8, stagger: .08, ease: 'power2.out' });
      reveal('#doctor-grid .doctor-card', { distance: 30, opacity: .15, scale: .985, duration: .8, stagger: .07, ease: 'power2.out' });
      reveal('.journey-heading > *', { distance: 24, opacity: 0, duration: .8, stagger: .08, ease: 'power2.out' });
      reveal('.steps li', { distance: 28, opacity: .2, duration: .75, stagger: .08, ease: 'power2.out' });
      reveal('.site-footer .wrap', { distance: 20, opacity: .3, duration: .75, ease: 'power2.out' });

      // Heartbeat line draws itself as the visit guide scrolls by.
      const pulsePath = find('#pulse-path');
      if (pulsePath) {
        const length = pulsePath.getTotalLength();
        gsap.fromTo('.pulse-trace', { strokeDasharray: length, strokeDashoffset: length }, {
          strokeDashoffset: 0, ease: 'none',
          scrollTrigger: { trigger: '#guide', start: 'top 93%', end: 'clamp(bottom 82%)', scrub: .45 },
        });
      }
      for (const step of all('.steps li')) {
        ScrollTrigger.create({
          trigger: step, start: 'clamp(top 77%)', end: 'max',
          onEnter: () => step.classList.add('reached'),
          onLeaveBack: () => step.classList.remove('reached'),
        });
      }

      // Re-stagger cards when department filters change the visible set.
      const animateFiltered = () => {
        requestAnimationFrame(() => {
          const visible = all('#doctor-grid .doctor-card').filter(card => !card.hidden && isShown(card));
          if (!visible.length) return;
          gsap.fromTo(visible, { y: 14, opacity: .25 }, {
            y: 0, opacity: 1, duration: .42, ease: 'power2.out', stagger: .045,
            overwrite: 'auto', clearProps: 'transform,opacity',
          });
        });
      };
      all('.dept-filter-btn').forEach(btn => on(btn, 'click', animateFiltered));
      on(find('#clear-search'), 'click', animateFiltered);

      // Login / register dialog entrance and tab switch.
      const modal = find('#login-modal');
      if (modal) {
        const animateModal = () => {
          const body = modal.querySelector('.auth-body');
          if (!body) return;
          gsap.fromTo(body, { y: 18, opacity: .3, scale: .985 }, {
            y: 0, opacity: 1, scale: 1, duration: .45, ease: 'power3.out', clearProps: 'transform,opacity',
          });
        };
        if (modal.open) animateModal();
        else {
          const mo = new MutationObserver(() => { if (modal.open) animateModal(); });
          mo.observe(modal, { attributes: true, attributeFilter: ['open'] });
          cleanups.push(() => mo.disconnect());
        }
        all('[data-auth-tab]').forEach(tab => on(tab, 'click', () => {
          const panel = modal.querySelector('[data-auth-panel="' + tab.dataset.authTab + '"]');
          if (panel && !panel.classList.contains('hidden')) {
            gsap.fromTo(panel, { y: 10, opacity: .25 }, {
              y: 0, opacity: 1, duration: .32, ease: 'power2.out', clearProps: 'transform,opacity',
            });
          }
        }));
      }
    }

    // --- Patient / staff / admin portal pages -------------------------------
    if (find('.panel')) {
      const intro = all(
        '.portal-main > .dashboard-top, .portal-main > .visit-row, .portal-main > h1, ' +
        '.portal-main > .filter-form, .portal-main > .specialist > .return-link, .portal-main > p'
      ).filter(isShown);
      if (intro.length) {
        gsap.from(intro, {
          y: 18, opacity: .25, duration: .65, stagger: .07, ease: 'power3.out',
          delay: splash ? 3.18 : 0, clearProps: 'transform,opacity',
        });
      }

      reveal('.portal-main > h2, .portal-main .card:not([role], [data-status-url], .booking-summary, .metric-grid .card), .metric-grid', {
        distance: 13, opacity: .35, duration: .55,
      });
      reveal('.tickets .card[data-status-url]', { distance: 20, opacity: .25, duration: .65 });
      reveal('.portal-main table tbody tr', { distance: 8, opacity: .4, duration: .4, stagger: .035, batchMax: 8 });

      // Queue tickets: the ticket number lands with a little bounce.
      for (const code of all('.ticket-code')) {
        gsap.from(code, {
          scale: .86, y: 10, opacity: .2, duration: .7, ease: 'back.out(1.6)', delay: .12,
          clearProps: 'transform,opacity',
          scrollTrigger: { trigger: code, start: 'top 95%', once: true },
        });
      }

      // Metric cards count up when they scroll into view.
      const numbers = all('.metric-grid .card > .font-mono');
      if (numbers.length) {
        ScrollTrigger.create({
          trigger: '.metric-grid', start: 'top 92%', once: true,
          onEnter: () => numbers.forEach(countUp),
        });
      }

      // Charts (analytics and any future data bars).
      for (const direction of ['x', 'y']) {
        const bars = all('[data-bar="' + direction + '"]');
        if (!bars.length) continue;
        gsap.from(bars, {
          [direction === 'x' ? 'scaleX' : 'scaleY']: 0,
          transformOrigin: direction === 'x' ? 'left center' : 'bottom center',
          stagger: { amount: .3 }, duration: .62, ease: 'power2.out',
          scrollTrigger: { trigger: bars[0].closest('section'), start: 'top 94%', once: true },
        });
      }

      // Reading progress line tracks scroll position.
      gsap.to('.reading-progress', {
        scaleX: 1, ease: 'none',
        scrollTrigger: { start: 0, end: 'max', scrub: true },
      });

      lift('.panel .btn, .panel .btn-alt, .panel .access-btn');
    }

    // --- Email verification (OTP) page --------------------------------------
    const verifyCard = find('.verify-card');
    if (verifyCard) {
      gsap.timeline({ defaults: { ease: 'power3.out' }, delay: splash ? 3.18 : 0 })
        .from(verifyCard, { y: 26, opacity: .25, scale: .985, duration: .65, clearProps: 'transform,opacity' })
        .from(verifyCard.children, { y: 12, opacity: .2, duration: .5, stagger: .06, clearProps: 'transform,opacity' }, '-=.38');
      const badge = verifyCard.querySelector('span.inline-flex');
      if (badge) {
        gsap.from(badge, {
          scale: .5, rotate: -8, duration: .55, ease: 'back.out(2)', delay: .2, clearProps: 'transform',
        });
      }
      const otpInput = find('#otp-code');
      if (otpInput) {
        on(otpInput, 'input', () => {
          if (otpInput.value.length === 1) {
            gsap.fromTo(otpInput, { scale: 1.02 }, {
              scale: 1, duration: .25, ease: 'power2.out', clearProps: 'transform',
            });
          }
        });
      }
      lift('.verify-card button[type=submit]');
    }

    // --- Waiting-room display ----------------------------------------------
    if (find('.display-header')) {
      gsap.timeline({ defaults: { ease: 'power3.out' } })
        .from('.display-header > *', { y: -14, opacity: 0, duration: .55, stagger: .07, clearProps: 'transform,opacity' })
        .from('.display-heading > *', { y: 14, opacity: 0, duration: .55, stagger: .08, clearProps: 'transform,opacity' }, '-=.3');
      reveal('.queue-card', { distance: 22, opacity: .2, scale: .97, duration: .6, stagger: .08, batchMax: 8 });

      // Each 5-second refresh replaces the cards; animate the new set in and
      // give the "now serving" number a brief pulse.
      const grid = find('#display-grid');
      if (grid) {
        const mo = new MutationObserver(() => {
          const cards = [...grid.querySelectorAll('.queue-card')];
          if (!cards.length) return;
          gsap.fromTo(cards, { y: 14, opacity: .45, scale: .99 }, {
            y: 0, opacity: 1, scale: 1, duration: .45, stagger: .06, ease: 'power3.out',
            overwrite: 'auto', clearProps: 'transform,opacity',
          });
          const serving = grid.querySelector('.serving-number');
          if (serving) {
            gsap.fromTo(serving, { scale: 1.1 }, {
              scale: 1, duration: .7, ease: 'power3.out', clearProps: 'transform',
            });
          }
        });
        mo.observe(grid, { childList: true });
        cleanups.push(() => mo.disconnect());
      }
    }

    // The tour, doctor filters, open details and QR tickets can all change
    // subsequent section positions without firing a viewport resize event.
    let refreshTimer;
    const observer = new ResizeObserver(() => {
      clearTimeout(refreshTimer);
      refreshTimer = setTimeout(() => ScrollTrigger.refresh(), 100);
    });
    const main = find('main');
    if (main) observer.observe(main);
    return () => {
      cleanups.forEach(fn => fn());
      observer.disconnect();
      clearTimeout(refreshTimer);
      all('.steps .reached').forEach(step => step.classList.remove('reached'));
    };
  });
})();
