// Desktop page ruler. Wheel, keyboard and anchor navigation still scroll the document.
(() => {
  const ruler = document.querySelector('.page-ruler');
  if (!ruler) return;

  const desktop = matchMedia('(min-width: 1024px) and (min-height: 480px) and (hover: hover) and (pointer: fine) and (forced-colors: none)');
  const root = document.documentElement;
  const scale = ruler.querySelector('.ruler-scale');
  const marker = ruler.querySelector('.ruler-marker');
  const slider = ruler.querySelector('input');
  const links = [...ruler.querySelectorAll('a')];
  const sections = links.map(link => document.querySelector(link.hash));
  let offsets, travel, frame, current;

  for (let i = 0; i <= 100; i++) {
    const tick = document.createElement('span');
    tick.style.top = i + '%';
    if (i % 5 === 0) tick.dataset.value = i;
    scale.append(tick);
  }

  function draw() {
    frame = 0;
    if (!desktop.matches || !travel) return;
    const y = Math.max(0, Math.min(scrollY, travel));
    const percent = y / travel * 100;
    slider.value = percent;
    marker.textContent = Math.round(percent) + '%';
    marker.style.top = 16 + (innerHeight - 32) * percent / 100 + 'px';
    scale.style.transform = 'translateY(' + -y + 'px)';

    const active = y >= travel - 1 ? links.length - 1
      : offsets.findLastIndex(top => top <= y + innerHeight * .35);
    links.forEach((link, i) => {
      // Stack off-screen headings against the nearest edge without overlapping.
      const top = Math.max(84 + i * 32, Math.min(offsets[i] - y, innerHeight - 16 - (links.length - i) * 32));
      link.style.top = top + 'px';
      if (current !== active) {
        if (i === active) link.setAttribute('aria-current', 'location');
        else link.removeAttribute('aria-current');
      }
    });
    current = active;
  }

  function measure() {
    root.classList.toggle('ruler-ready', desktop.matches);
    if (!desktop.matches) return;
    travel = root.scrollHeight - innerHeight;
    offsets = sections.map(section => section.getBoundingClientRect().top + scrollY);
    scale.style.height = root.scrollHeight - 32 + 'px';
    [...scale.children].forEach((tick, i) => {
      const position = 16 + (root.scrollHeight - 32) * i / 100;
      const section = offsets.findLastIndex(top => top <= position);
      tick.classList.toggle('on-light', section === 1 || section >= 3);
    });
    draw();
  }

  slider.addEventListener('input', () => {
    window.scrollTo({ top: travel * slider.valueAsNumber / 100, behavior: 'instant' });
  });
  window.addEventListener('scroll', () => {
    if (desktop.matches && !frame) frame = requestAnimationFrame(draw);
  }, { passive: true });
  desktop.addEventListener('change', measure);
  window.addEventListener('resize', measure);
  new ResizeObserver(measure).observe(document.querySelector('main'));
  measure();
})();

    (function () {
      // Live Queue Simulation in Section 03 + Hero Badge
      let patientsAhead = 3;
      let servingNum = 4;
      const queueStatusEl = document.getElementById('widget-queue-status');
      const progressBarEl = document.getElementById('widget-progress-bar');
      const progressPctEl = document.getElementById('widget-progress-pct');
      const heroServingEl = document.getElementById('hero-now-serving');
      const advanceBtn = document.getElementById('advance-queue-btn');

      if (advanceBtn) {
        advanceBtn.addEventListener('click', function () {
          if (patientsAhead > 0) {
            patientsAhead -= 1;
            servingNum += 1;
          } else {
            patientsAhead = 3;
            servingNum = 4;
          }
          const mins = patientsAhead * 12;
          const pct = patientsAhead === 0 ? 100 : Math.min(95, 100 - patientsAhead * 12);
          queueStatusEl.textContent = patientsAhead === 0
            ? 'Your turn now • Room 302'
            : `${patientsAhead} ${patientsAhead === 1 ? 'patient' : 'patients'} ahead • ~${mins} mins`;
          progressBarEl.style.width = `${pct}%`;
          progressPctEl.textContent = `${pct}%`;
          heroServingEl.textContent = `A-00${servingNum}`;
        });
      }

      // Directory Search & Department Filter
      const searchInput = document.getElementById('doctor-search-input');
      const filterButtons = document.querySelectorAll('.dept-filter-btn');
      const doctorCards = document.querySelectorAll('.doctor-card');
      const emptyState = document.getElementById('empty-directory-state');
      let activeDept = 'All';

      function filterDoctors() {
        const query = (searchInput.value || '').trim().toLowerCase();
        let visibleCount = 0;
        doctorCards.forEach(function (card) {
          const name = (card.dataset.doctorName || '').toLowerCase();
          const dept = (card.dataset.doctorDept || '');
          const days = (card.dataset.doctorDays || '').toLowerCase();
          const matchesDept = activeDept === 'All' || dept === activeDept;
          const matchesQuery = !query || name.includes(query) || dept.toLowerCase().includes(query) || days.includes(query);
          if (matchesDept && matchesQuery) {
            card.classList.remove('hidden');
            visibleCount += 1;
          } else {
            card.classList.add('hidden');
          }
        });
        if (visibleCount === 0) {
          emptyState.classList.remove('hidden');
        } else {
          emptyState.classList.add('hidden');
        }
      }

      filterButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
          activeDept = btn.dataset.dept;
          filterButtons.forEach(function (b) {
            const isSelected = b === btn;
            b.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
            if (isSelected) {
              b.className = 'dept-filter-btn px-4 py-2 rounded-full bg-light-primary text-light-on-primary font-label text-label-md transition-colors duration-state-change';
            } else {
              b.className = 'dept-filter-btn px-4 py-2 rounded-full bg-crisp-white border border-light-outline-variant text-light-on-surface-variant font-label text-label-md hover:border-light-primary hover:text-light-primary transition-colors duration-state-change';
            }
          });
          filterDoctors();
        });
      });

      if (searchInput) {
        searchInput.addEventListener('input', filterDoctors);
      }

      // Login / Register Modal
      const loginModal = document.getElementById('login-modal');
      const openLoginBtn = document.getElementById('open-login-btn');
      const closeLoginBtn = document.getElementById('close-login-modal');
      if (loginModal) {
        const tabs = loginModal.querySelectorAll('[data-auth-tab]');
        const panels = loginModal.querySelectorAll('[data-auth-panel]');
        const activeCls = ['bg-light-primary', 'text-light-on-primary'];
        const idleCls = ['text-light-on-surface-variant', 'hover:text-light-primary'];

        const switchTab = function (name) {
          tabs.forEach(function (t) {
            const on = t.dataset.authTab === name;
            activeCls.forEach(function (c) { t.classList.toggle(c, on); });
            idleCls.forEach(function (c) { t.classList.toggle(c, !on); });
          });
          panels.forEach(function (p) {
            const on = p.dataset.authPanel === name;
            p.classList.toggle('hidden', !on);
            p.classList.toggle('flex', on);
          });
        };
        const openModal = function (tab) {
          switchTab(tab || 'login');
          loginModal.classList.remove('hidden');
          loginModal.classList.add('flex');
        };
        const closeModal = function () {
          loginModal.classList.add('hidden');
          loginModal.classList.remove('flex');
        };

        tabs.forEach(function (t) {
          t.addEventListener('click', function () { switchTab(t.dataset.authTab); });
        });
        if (openLoginBtn) openLoginBtn.addEventListener('click', function () { openModal('login'); });
        if (closeLoginBtn) closeLoginBtn.addEventListener('click', closeModal);
        loginModal.addEventListener('click', function (e) { if (e.target === loginModal) closeModal(); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeModal(); });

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

        // Re-open on the right tab when the server returned validation errors
        if (loginModal.dataset.open) openModal(loginModal.dataset.open);
        else if (new URLSearchParams(window.location.search).has('login')) openModal('login');
        else switchTab('login');
      }

      // AsciiFooter Engine (MEDIORA)
      (function initAsciiFooter() {
        const root = document.getElementById('mediora-ascii-footer');
        const cv = document.getElementById('af-canvas');
        const tg = document.getElementById('af-theme-toggle');
        const backTop = document.getElementById('af-back-to-top');
        if (!root || !cv) return;
        const ctx = cv.getContext('2d');
        if (!ctx) return;

        const brand = 'MEDIORA';
        const ramp = ' .:-=+*#%@';
        const stretch = 1.38;
        const transitionMs = 1600;
        const LV = 24;
        const accentRgb = '61,80,232';
        const rnd = (i) => { const x = Math.sin(i * 127.1 + 311.7) * 43758.5453; return x - Math.floor(x); };

        const L = { dark: false, tStart: -1, colT: -1e9, ox: 0, oy: 0, maxR: 1, dirty: true };
        let W = 0, H = 0, cw = 0, gw = 0, gh = 0, cells = [], atlas = null, atlasFor = '';
        let px = -1e4, py = -1e4, inside = false, last = performance.now();
        const dpr = Math.min(2, window.devicePixelRatio || 1);
        let nearFooter = false;
        let frameId = 0;

        function scheduleFrame() {
          if (nearFooter && !frameId) frameId = requestAnimationFrame(frame);
        }

        function build() {
          if (!nearFooter) return;
          scheduleFrame();
          W = cv.clientWidth; H = Math.round(W * 0.32);
          if (!W) return;
          cv.width = W * dpr; cv.height = H * dpr; cv.style.height = H + 'px';
          cw = Math.max(5, W / 210); const ch = cw * 1.5;
          const m = document.createElement('canvas'); m.width = W; m.height = H;
          const mx = m.getContext('2d');
          mx.font = `800 ${H / stretch}px Inter, sans-serif`;
          const sc = W / mx.measureText(brand).width;
          mx.font = `800 ${H / stretch * sc * 0.97}px Inter, sans-serif`;
          let mt = mx.measureText(brand);
          const base = H * 1.03, room = base - H * 0.03;
          if (mt.actualBoundingBoxAscent * stretch > room) {
            mx.font = `800 ${H / stretch * sc * 0.97 * room / (mt.actualBoundingBoxAscent * stretch)}px Inter, sans-serif`;
            mt = mx.measureText(brand);
          }
          mx.save(); mx.scale(1, stretch); mx.fillText(brand, (W - mt.width) / 2, base / stretch); mx.restore();
          const d = mx.getImageData(0, 0, W, H).data;
          cells = [];
          for (let y = 0; y < H; y += ch) {
            for (let x = 0; x < W; x += cw) {
              let s = 0, n = 0;
              for (let yy = 0; yy < ch; yy += 2) {
                for (let xx = 0; xx < cw; xx += 2) {
                  const qx = Math.floor(x + xx), qy = Math.floor(y + yy);
                  if (qx < W && qy < H) { s += d[(qy * W + qx) * 4 + 3]; n++; }
                }
              }
              const cov = s / n / 255;
              if (cov < 0.04) continue;
              const i = cells.length;
              const gi = Math.min(ramp.length - 1, Math.round(cov * (ramp.length - 1)));
              cells.push({ x: x + cw / 2, y: y + ch / 2, cov, g: ramp[gi], gi, heat: 0, delay: rnd(i) * 0.35, seed: rnd(i + 7), wait: 0 });
            }
          }
          ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
          gw = Math.ceil(cw * 1.4); gh = Math.ceil(ch * 1.15); atlasFor = '';
          L.dirty = true;
        }

        function ensureAtlas() {
          const key = ramp + '|' + accentRgb + '|' + gw;
          if (atlas && atlasFor === key) return;
          atlasFor = key;
          atlas = document.createElement('canvas');
          atlas.width = ramp.length * gw * dpr;
          atlas.height = (LV + 1) * gh * dpr;
          const ax = atlas.getContext('2d');
          ax.scale(dpr, dpr);
          ax.font = `500 ${Math.round(cw * 1.35)}px "JetBrains Mono", ui-monospace, monospace`;
          ax.textAlign = 'center'; ax.textBaseline = 'middle';
          for (let r = 0; r <= LV; r++) {
            const l = Math.round(18 + (232 - 18) * r / (LV - 1));
            ax.fillStyle = r === LV ? `rgb(${accentRgb})` : `rgb(${l},${l},${Math.min(255, l + 6)})`;
            for (let k = 1; k < ramp.length; k++) {
              ax.fillText(ramp[k], k * gw + gw / 2, r * gh + gh / 2);
            }
          }
        }

        const pos = (e) => { const r = cv.getBoundingClientRect(); px = e.clientX - r.left; py = e.clientY - r.top; inside = true; L.dirty = true; scheduleFrame(); };
        const leave = () => { inside = false; px = py = -1e4; };
        cv.addEventListener('pointermove', pos);
        cv.addEventListener('pointerdown', pos);
        cv.addEventListener('pointerleave', leave);

        function frame(now) {
          frameId = 0;
          if (!nearFooter) return;
          const dt = Math.min(0.05, (now - last) / 1000); last = now;
          const tt = L.tStart < 0 ? -1 : Math.max(0, (now - L.tStart) / transitionMs);
          const waving = tt >= 0 && tt <= 1;
          if (tt > 1) L.tStart = -1;
          const ring = waving ? L.maxR * (0.5 - 0.5 * Math.cos(Math.PI * tt)) : -1;
          let active = waving || inside || now - L.colT < 1050;
          const r = Math.max(120, W * 0.13), t = now / 1000;
          for (const c of cells) {
            if (inside) {
              const d = Math.hypot(c.x - px, c.y - py), k = Math.max(0, 1 - d / r);
              if (k > 0) { c.wait += dt; if (c.wait > c.delay * (1 - k)) c.heat = Math.min(1, c.heat + dt * 6 * k); }
              else c.wait = 0;
            }
            if (c.heat > 0 && !(inside && Math.hypot(c.x - px, c.y - py) < r)) {
              c.heat = Math.max(0, c.heat - dt * (1.4 + c.seed * 1.6));
            }
            if (c.heat > 0.001) active = true;
          }
          if (active || L.dirty) {
            L.dirty = false;
            ctx.clearRect(0, 0, W, H);
            const ct = Math.min(1, Math.max(0, (now - L.colT) / 1000)), mixK = L.dark ? ct : 1 - ct;
            ensureAtlas();
            if (atlas) {
              const n1 = ramp.length - 1, tick14 = t * 14, tick9 = t * 9, shPhase = t * 6;
              for (let i = 0; i < cells.length; i++) {
                const c = cells[i]; let gi = c.gi, rot = 0, accent = false;
                const baseL = 158 - 104 * mixK, baseA = (0.35 + 0.2 * mixK) + c.cov * (0.5 - 0.1 * mixK), isDark = mixK > 0.5;
                let Lv = baseL, A = baseA;
                if (c.heat > 0.02) {
                  if (c.heat < 0.98 || ((tick9 + c.seed * 10) | 0) % 7 === 0) gi = 1 + (((tick14 + c.seed * 40) | 0) % n1);
                  const sw = Math.sin((c.x + c.y * 0.6) / 46 - shPhase), sh = sw > 0 ? (sw ** 6) * 0.45 * c.heat : 0;
                  Lv = baseL + ((isDark ? 205 : 18) - baseL) * c.heat * (1 - sh);
                  A = baseA + (1 - baseA) * c.heat;
                }
                if (waving) {
                  const dx = Math.hypot(c.x - L.ox, c.y - L.oy) - ring;
                  if (dx > -140 && dx < 140) {
                    const w = 1 - Math.abs(dx) / 140, e = w * w * (3 - 2 * w);
                    if (e > 0.02) { rot = (c.seed - 0.5) * Math.PI * 1.4 * e; gi = Math.max(1, Math.min(n1, Math.round((c.cov * 0.6 + 0.4 * e) * n1))); accent = true; A = baseA * (1 - e) + e; }
                  }
                }
                const row = accent ? LV : Math.max(0, Math.min(LV - 1, Math.round((Lv - 18) / (232 - 18) * (LV - 1))));
                ctx.globalAlpha = A > 1 ? 1 : A;
                const sx = gi * gw * dpr, sy = row * gh * dpr, sW = gw * dpr, sH = gh * dpr;
                if (rot) { ctx.save(); ctx.translate(c.x, c.y); ctx.rotate(rot); ctx.drawImage(atlas, sx, sy, sW, sH, -gw / 2, -gh / 2, gw, gh); ctx.restore(); }
                else ctx.drawImage(atlas, sx, sy, sW, sH, c.x - gw / 2, c.y - gh / 2, gw, gh);
              }
              ctx.globalAlpha = 1;
            }
          }
          if (active) scheduleFrame();
        }

        if (tg) {
          if (localStorage.getItem('mediora-theme') === 'dark') {
            L.dark = true;
            root.classList.add('af-dark');
            document.documentElement.classList.add('dark-theme');
            tg.setAttribute('aria-pressed', 'true');
            tg.setAttribute('aria-label', 'Switch to light theme');
          }

          tg.addEventListener('click', function () {
            L.dark = !L.dark;
            root.classList.toggle('af-dark', L.dark);
            document.documentElement.classList.toggle('dark-theme', L.dark);
            localStorage.setItem('mediora-theme', L.dark ? 'dark' : 'light');
            tg.setAttribute('aria-pressed', String(L.dark));
            tg.setAttribute('aria-label', L.dark ? 'Switch to light theme' : 'Switch to dark theme');
            const cr = cv.getBoundingClientRect(), tr = tg.getBoundingClientRect();
            L.ox = tr.left + tr.width / 2 - cr.left;
            L.oy = tr.top + tr.height / 2 - cr.top;
            L.maxR = Math.max(Math.hypot(L.ox, L.oy - H), Math.hypot(L.ox - W, L.oy - H), Math.hypot(L.ox, L.oy), Math.hypot(L.ox - W, L.oy)) + 160;
            L.tStart = performance.now() + 16;
            L.colT = L.tStart;
            L.dirty = true;
            scheduleFrame();
          });
        }

        if (backTop) {
          backTop.addEventListener('click', function (e) {
            e.preventDefault();
            window.scrollTo({ top: 0, behavior: 'smooth' });
          });
        }

        const fonts = document.fonts;
        const activate = () => {
          nearFooter = true;
          if (!W && fonts) {
            Promise.allSettled([fonts.load('800 100px Inter'), fonts.load('500 11px "JetBrains Mono"')]).then(build);
          }
          build();
        };
        if ('IntersectionObserver' in window) {
          new IntersectionObserver(([entry]) => {
            if (entry.isIntersecting) activate();
            else { nearFooter = false; leave(); }
          }, { rootMargin: '300px' }).observe(cv);
        } else activate();
        new ResizeObserver(() => { if (cv.clientWidth !== W) build(); }).observe(cv);
      })();
    })();
  

// Scroll motion engine: reveal + stagger + parallax drift
(() => {
  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)');
  // On repeat visits the hero is already visible, so don't hide and reveal it again.
  const intro = document.getElementById('mediora-preloader');
  const els = Array.from(document.querySelectorAll('[data-reveal]'))
    .filter(el => intro || !el.closest('#hero'));
  if (!els.length) return;

  const scopes = new Map();
  els.forEach((el) => {
    el.classList.add('motion-reveal');
    const scope = el.closest('[data-reveal-group]') || el.closest('section, footer, .af') || document.body;
    const index = scopes.get(scope) || 0;
    scopes.set(scope, index + 1);
    const delay = el.dataset.revealDelay ? Number(el.dataset.revealDelay) : Math.min(index, 6) * 90;
    el.style.setProperty('--reveal-delay', delay + 'ms');
  });

  const revealAll = () => els.forEach((el) => el.classList.add('is-visible'));

  if (reduce.matches || !('IntersectionObserver' in window)) {
    revealAll();
  } else {
    const settle = (el) => {
      el.classList.add('is-settled');
      el.style.setProperty('--reveal-delay', '0ms');
    };
    const onReveal = (el) => {
      const done = (e) => {
        if (e.target !== el || e.propertyName !== 'opacity') return;
        settle(el);
        el.removeEventListener('transitionend', done);
      };
      el.addEventListener('transitionend', done);
      setTimeout(() => settle(el), 2400);
    };

    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (!entry.isIntersecting) return;
          entry.target.classList.add('is-visible');
          onReveal(entry.target);
          observer.unobserve(entry.target);
        });
      },
      { threshold: 0.12, rootMargin: '0px 0px -8% 0px' }
    );

    const start = () => {
      els.forEach((el) => {
        const rect = el.getBoundingClientRect();
        // Anything already on screen at first paint should not wait for an intersection event.
        if (rect.top < window.innerHeight && rect.bottom > 0) {
          el.classList.add('is-visible');
          onReveal(el);
        } else {
          observer.observe(el);
        }
      });
    };

    // Hold the hero entrance behind the preloader curtain, with a hard fallback.
    const gate = document.getElementById('mediora-preloader');
    if (!gate || gate.classList.contains('preloader-done')) {
      start();
    } else {
      document.addEventListener('mediora:preloader-done', start, { once: true });
      setTimeout(start, 4500);
    }

    window.addEventListener('pageshow', (e) => { if (e.persisted) revealAll(); });
  }

  // Subtle scroll-linked drift for marked media
  if (!reduce.matches) {
    const media = Array.from(document.querySelectorAll('[data-parallax]'));
    if (media.length) {
      let raf = 0;
      const update = () => {
        raf = 0;
        media.forEach((el) => {
          const rect = el.getBoundingClientRect();
          const section = el.closest('section') || el.parentElement;
          // Stay inside the 8% overscale so no edges can ever show.
          const travel = Math.min(Math.max(rect.height, 1) * 0.035, 40);
          const offset = Math.max(-1, Math.min(1, -rect.top / Math.max(section.offsetHeight, 1))) * travel;
          el.style.transform = `translate3d(0, ${offset.toFixed(1)}px, 0) scale(1.08)`;
        });
      };
      const queue = () => { if (!raf) raf = requestAnimationFrame(update); };
      window.addEventListener('scroll', queue, { passive: true });
      window.addEventListener('resize', queue);
      update();
    }
  }
})();

// Smooth Parallax Effect
(function () {
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

  const elements = document.querySelectorAll('[data-parallax]');
  if (!elements.length) return;

  let ticking = false;

  const update = () => {
    const vh = window.innerHeight;
    elements.forEach((el) => {
      const speed = parseFloat(el.dataset.parallax) || 0;
      const scale = el.dataset.parallaxScale || '1';
      const rect = el.parentElement.getBoundingClientRect();
      if (rect.bottom < 0 || rect.top > vh) return;

      const offset = -rect.top * speed;
      el.style.transform = `translate3d(0, ${offset.toFixed(2)}px, 0) scale(${scale})`;
    });
    ticking = false;
  };

  window.addEventListener('scroll', () => {
    if (!ticking) {
      requestAnimationFrame(update);
      ticking = true;
    }
  }, { passive: true });

  update();
})();

// GSAP + ScrollTrigger Enhancements
(function () {
  if (typeof gsap === 'undefined' || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

  if (typeof ScrollTrigger !== 'undefined') {
    gsap.registerPlugin(ScrollTrigger);

    // Smooth GSAP ScrollTrigger parallax on [data-parallax]
    document.querySelectorAll('[data-parallax]').forEach((el) => {
      const speed = parseFloat(el.dataset.parallax) || 0.2;
      const scale = parseFloat(el.dataset.parallaxScale || '1');
      gsap.fromTo(
        el,
        { y: 0, scale },
        {
          y: () => -window.innerHeight * speed * 0.45,
          scale,
          ease: 'none',
          scrollTrigger: {
            trigger: el.closest('section') || el.parentElement,
            start: 'top bottom',
            end: 'bottom top',
            scrub: true,
          },
        }
      );
    });

    // Staggered GSAP reveal for doctor cards
    const cards = gsap.utils.toArray('#directory .doctor-card');
    if (cards.length) {
      gsap.from(cards, {
        y: 32,
        opacity: 0,
        duration: 0.9,
        stagger: 0.12,
        ease: 'power3.out',
        clearProps: 'transform,opacity',
        scrollTrigger: {
          trigger: '#doctor-grid',
          start: 'top 85%',
          once: true,
        },
      });
    }
  }
})();
