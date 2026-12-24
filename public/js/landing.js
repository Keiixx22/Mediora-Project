(() => {
  const find = selector => document.querySelector(selector);
  const header = find('.site-header');
  const menu = find('#site-links');
  const toggle = find('#menu-toggle');
  const motion = matchMedia('(prefers-reduced-motion: reduce)');
  const portrait = matchMedia('(max-width: 760px), (max-aspect-ratio: 1/1)');
  const compact = matchMedia('(max-height: 600px) and (orientation: landscape)');
  const hero = find('#hero');
  const stage = find('.stage');
  const canvas = find('#hospital');
  const reception = find('#reception');
  const intro = find('.hero-copy');
  const cue = find('.scroll-cue');
  const stops = [...document.querySelectorAll('[data-stop]')];
  const directory = find('#directory');
  const guide = find('#guide');
  const ruler = find('.page-ruler');
  const marker = ruler.firstElementChild;

  function setMenu(open) {
    toggle.setAttribute('aria-expanded', String(open));
    menu.classList.toggle('open', open);
  }
  toggle.addEventListener('click', () => setMenu(!menu.classList.contains('open')));
  document.addEventListener('click', event => {
    if (!toggle.contains(event.target)) setMenu(false);
  });
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && menu.classList.contains('open')) {
      setMenu(false);
      toggle.focus();
    }
  });

  const search = find('#doctor-search-input');
  const filters = document.querySelectorAll('.dept-filter-btn');
  const doctors = [...document.querySelectorAll('.doctor-card')];
  const empty = find('#empty-directory-state');
  let department = '';
  function filterDoctors() {
    const query = search.value.trim().toLowerCase();
    for (const card of doctors) {
      const { doctorName, doctorDept, doctorDays } = card.dataset;
      card.hidden = Boolean(department && department !== doctorDept)
        || ![doctorName, doctorDept, doctorDays].some(value => value.toLowerCase().includes(query));
    }
    empty.hidden = doctors.some(card => !card.hidden);
    filters.forEach(btn => btn.setAttribute('aria-pressed', String(department === btn.dataset.dept)));
    schedule();
  }
  search.addEventListener('input', filterDoctors);
  filters.forEach(btn => btn.addEventListener('click', () => {
    department = btn.dataset.dept;
    filterDoctors();
  }));
  find('#clear-search')?.addEventListener('click', () => {
    search.value = department = '';
    filterDoctors();
    search.focus();
  });

  const loginModal = find('#login-modal');
  if (loginModal) {
    const tabs = loginModal.querySelectorAll('[data-auth-tab]');
    const panels = loginModal.querySelectorAll('[data-auth-panel]');
    function switchTab(name) {
      tabs.forEach(t => t.setAttribute('aria-pressed', String(t.dataset.authTab === name)));
      panels.forEach(p => {
        p.classList.toggle('hidden', p.dataset.authPanel !== name);
        p.classList.toggle('flex', p.dataset.authPanel === name);
      });
      loginModal.scrollTop = 0;
    }
    function openModal(name) {
      switchTab(name);
      loginModal.showModal();
    }
    tabs.forEach(t => t.addEventListener('click', () => switchTab(t.dataset.authTab)));
    find('#open-login-btn').addEventListener('click', () => openModal('login'));
    find('#close-login-modal').addEventListener('click', () => loginModal.close());
    loginModal.addEventListener('click', e => {
      if (e.target === loginModal) loginModal.close();
    });
    if (loginModal.dataset.open) openModal(loginModal.dataset.open);
    else if (new URLSearchParams(location.search).has('login')) openModal('login');

    // --- Phone validation (mirrors App\\Support\\Phone on the server) ---
    const normalizePhone = function (raw) {
      const d = String(raw).replace(/\D/g, '');
      if (d.startsWith('620')) return '62' + d.slice(3);
      if (d.startsWith('62')) return d;
      if (d.startsWith('0')) return '62' + d.slice(1);
      if (d.startsWith('8')) return '62' + d;
      return d;
    };
    const phoneOk = function (v) { return /^62\d{8,13}$/.test(normalizePhone(v)); };
    const regForm = loginModal.querySelector('[data-auth-panel="register"]');
    const phoneInput = document.getElementById('reg-phone');
    const phoneErr = document.getElementById('reg-phone-error');
    const regAlert = document.getElementById('register-alert');
    const setPhoneError = function (show) {
      if (!phoneErr) return;
      phoneErr.classList.toggle('hidden', !show);
      if (phoneInput) phoneInput.classList.toggle('border-red-500', show);
    };
    if (phoneInput) {
      phoneInput.addEventListener('blur', function () {
        if (phoneInput.value.trim()) setPhoneError(!phoneOk(phoneInput.value));
      });
      phoneInput.addEventListener('input', function () {
        if (phoneOk(phoneInput.value)) setPhoneError(false);
      });
    }
    if (regForm && phoneInput) {
      regForm.addEventListener('submit', function (e) {
        if (!phoneOk(phoneInput.value)) {
          e.preventDefault();
          setPhoneError(true);
          if (regAlert) {
            regAlert.textContent = 'Invalid phone number format. Example: 08123456789';
            regAlert.classList.remove('hidden');
          }
          phoneInput.focus();
        }
      });
    }

    // --- Loading state so the button doesn't look frozen / get double-clicked ---
    panels.forEach(function (form) {
      form.addEventListener('submit', function (e) {
        if (e.defaultPrevented) return;
        const btn = form.querySelector('button[type="submit"]');
        if (!btn) return;
        const label = btn.querySelector('span');
        btn.dataset.label = label ? label.textContent : '';
        if (label) label.textContent = form.dataset.authPanel === 'register' ? 'Creating account…' : 'Signing in…';
        btn.disabled = true;
        btn.classList.add('opacity-60', 'cursor-wait');
      });
    });
    window.addEventListener('pageshow', function () {
      panels.forEach(function (form) {
        const btn = form.querySelector('button[type="submit"]');
        if (!btn || !btn.disabled) return;
        const label = btn.querySelector('span');
        if (label && btn.dataset.label) label.textContent = btn.dataset.label;
        btn.disabled = false;
        btn.classList.remove('opacity-60', 'cursor-wait');
      });
    });


  }

  // The tour follows native scroll. While the hero is on screen a light rAF loop
  // keeps the living scene (trees, beacons, camera drift) animating; it pauses
  // when the hero scrolls away, the tab is hidden or motion is reduced.
  let tour, loading = false, failed = false, frame = 0, lastProgress = -1, currentStop = -1;
  let travel = 0, ambience = 0, renderedAt = 0;
  const startedAt = performance.now();
  const seconds = now => Math.max(0, (now - startedAt) / 1000);
  const clamp = value => Math.min(1, Math.max(0, value));
  const navLinks = [...menu.querySelectorAll('a[href^="#"]')];

  function schedule() {
    if (!frame) frame = requestAnimationFrame(update);
  }

  function update(now) {
    frame = 0;
    const y = Math.max(0, scrollY);
    const end = document.documentElement.scrollHeight - innerHeight;
    const section = guide.offsetTop <= y + innerHeight * .4 || y >= end - 2 ? guide
      : directory.offsetTop <= y + innerHeight * .4 ? directory : hero;
    const progress = travel ? clamp(y / travel) : 0;
    header.classList.toggle('scrolled', y > 24);
    marker.style.top = clamp(y / Math.max(1, end)) * 100 + '%';
    for (const link of navLinks) {
      if (link.hash === '#' + section.id) link.setAttribute('aria-current', 'location');
      else link.removeAttribute('aria-current');
    }
    if (!travel || progress === lastProgress) return;
    lastProgress = progress;
    const fade = clamp(1 - progress / .17);
    const arrival = clamp((progress - .76) / .12);
    stage.style.setProperty('--intro', fade);
    stage.style.setProperty('--arrival', arrival);
    intro.inert = fade === 0;
    reception.inert = arrival === 0;
    stage.classList.toggle('in-transit', progress > .19);
    const stop = progress < .25 ? 0 : progress < .7 ? 1 : 2;
    if (currentStop !== stop) {
      currentStop = stop;
      stops.forEach((button, i) => button.setAttribute('aria-pressed', String(i === stop)));
      find('#stop-name').textContent = stops[stop].getAttribute('aria-label');
    }
    const arrived = progress > .81;
    cue.href = arrived ? '#directory' : '#reception';
    find('.cue-text').textContent = arrived ? 'Find a doctor' : 'Scroll to enter';
    tour.render(progress, seconds(now));
    renderedAt = performance.now();
  }

  function ambient(now) {
    ambience = 0;
    if (!tour || failed || motion.matches || compact.matches) return;
    ambience = requestAnimationFrame(ambient);
    if (document.hidden) return;
    const bounds = hero.getBoundingClientRect();
    if (bounds.bottom <= 0 || bounds.top >= innerHeight) return;
    if (now - renderedAt < 12) return;
    tour.render(travel ? clamp(scrollY / travel) : 0, seconds(now));
    renderedAt = now;
  }

  function startAmbient() {
    if (!ambience && tour && !failed && !motion.matches && !compact.matches) ambience = requestAnimationFrame(ambient);
  }

  function jumpTo(position) {
    window.scrollTo({ top: travel * position, behavior: motion.matches ? 'instant' : 'smooth' });
  }
  stops.forEach(button => button.addEventListener('click', () => jumpTo(Number(button.dataset.stop))));
  cue.addEventListener('click', event => {
    if (cue.hash === '#reception') {
      event.preventDefault();
      jumpTo(.95);
    }
  });
  function seek(event) {
    const bounds = ruler.getBoundingClientRect();
    const fraction = clamp((event.clientY - bounds.top) / bounds.height);
    scrollTo(0, fraction * (document.documentElement.scrollHeight - innerHeight));
  }
  ruler.addEventListener('pointerdown', event => {
    ruler.setPointerCapture(event.pointerId);
    seek(event);
  });
  ruler.addEventListener('pointermove', event => {
    if (ruler.hasPointerCapture(event.pointerId)) seek(event);
  });

  function layout() {
    const active = Boolean(tour && !failed && !motion.matches && !compact.matches);
    const shifted = active !== hero.classList.contains('touring');
    const oldBottom = hero.offsetHeight;
    const y = scrollY;
    hero.classList.toggle('touring', active);
    travel = active ? hero.offsetHeight - stage.offsetHeight : 0;
    lastProgress = -1;
    if (active) {
      tour.resize(stage.clientWidth, stage.clientHeight, portrait.matches);
      startAmbient();
    } else {
      intro.inert = reception.inert = false;
      stage.style.removeProperty('--intro');
      stage.style.removeProperty('--arrival');
    }
    // Preserve links to the directory when the module finishes after navigation.
    if (shifted && y >= oldBottom - 150) window.scrollTo(0, y + hero.offsetHeight - oldBottom);
    schedule();
  }

  async function prepare() {
    if (loading || tour || failed || motion.matches || compact.matches || loginModal?.open) return;
    loading = true;
    try {
      const context = canvas.getContext('webgl2', { alpha: true, antialias: true });
      if (!context) {
        failed = true;
        return;
      }
      const [module] = await Promise.all([
        import(canvas.dataset.module),
        document.fonts.load('800 32px Manrope').catch(() => {}),
      ]);
      tour = await module.hospital(canvas, context);
      layout();
    } catch (error) {
      failed = true;
      layout();
      console.warn('Using the still hospital views.', error);
    } finally {
      loading = false;
    }
  }
  canvas.addEventListener('webglcontextlost', () => {
    failed = true;
    layout();
  });
  window.addEventListener('scroll', schedule, { passive: true });
  window.addEventListener('resize', layout);
  window.addEventListener('pageshow', filterDoctors);
  loginModal?.addEventListener('close', prepare);
  for (const query of [motion, compact]) query.addEventListener('change', () => {
    layout();
    prepare();
  });
  filterDoctors();
  prepare();
})();
