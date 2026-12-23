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

    // Start each reveal when it enters the viewport. No pre-hidden elements
    // that can strand a keyboard user, a restored tab or a deep link.
    function reveal(selector, distance = 18) {
      const targets = all(selector);
      if (!targets.length) return;
      ScrollTrigger.batch(targets, {
        start: 'top 96%',
        once: true,
        interval: .065,
        batchMax: 5,
        onEnter: elements => {
          const visible = elements.filter(el => el.offsetWidth && el.getBoundingClientRect().bottom > 0 && !el.contains(document.activeElement));
          if (visible.length) gsap.from(visible, {
            y: distance, opacity: .42, stagger: .055, duration: .55,
            ease: 'power3.out', overwrite: 'auto', clearProps: 'transform,opacity',
          });
        },
      });
    }

    if (find('.landing')) {
      const intro = find('#mediora-preloader');
      if (!location.hash && scrollY < 10 && !find('#login-modal[open]')) {
        gsap.from('.hero-copy > *', {
          delay: intro && !intro.hidden ? .46 : 0, y: 20, opacity: .35,
          duration: .75, ease: 'power3.out', stagger: .065, clearProps: 'transform,opacity',
        });
      }
      reveal('.directory-top > *, .departments, .doctor-card, .steps li, .site-footer .wrap', 26);
      const length = find('#pulse-path').getTotalLength();
      gsap.fromTo('.pulse-trace', { strokeDasharray: length, strokeDashoffset: length }, {
        strokeDashoffset: 0, ease: 'none',
        scrollTrigger: { trigger: '#guide', start: 'top 93%', end: 'clamp(bottom 82%)', scrub: .45 },
      });
      for (const step of all('.steps li')) {
        ScrollTrigger.create({
          trigger: step, start: 'clamp(top 77%)', end: 'max',
          onEnter: () => step.classList.add('reached'),
          onLeaveBack: () => step.classList.remove('reached'),
        });
      }
    }
    if (find('.panel')) {
      reveal('.portal-main > h2, .portal-main .card:not([role], [data-status-url], .booking-summary, .metric-grid .card), .metric-grid', 13);
      gsap.to('.reading-progress', {
        scaleX: 1, ease: 'none',
        scrollTrigger: { start: 0, end: 'max', scrub: true },
      });
      for (const direction of ['x', 'y']) {
        const bars = all('[data-bar="' + direction + '"]');
        if (!bars.length) continue;
        gsap.from(bars, {
          [direction === 'x' ? 'scaleX' : 'scaleY']: 0, transformOrigin: 'bottom left',
          stagger: { amount: .3 }, duration: .62, ease: 'power2.out',
          scrollTrigger: { trigger: bars[0].closest('section'), start: 'top 94%', once: true },
        });
      }
    }
    if (find('.display-header')) reveal('.display-heading, .queue-card', 10);

    // The tour, doctor filters, open details and QR tickets can all change
    // subsequent section positions without firing a viewport resize event.
    let refreshTimer;
    const observer = new ResizeObserver(() => {
      clearTimeout(refreshTimer);
      refreshTimer = setTimeout(() => ScrollTrigger.refresh(), 100);
    });
    observer.observe(find('main'));
    return () => {
      observer.disconnect();
      clearTimeout(refreshTimer);
      all('.steps .reached').forEach(step => step.classList.remove('reached'));
    };
  });
})();
