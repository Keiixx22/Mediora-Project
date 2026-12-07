/* ==========================================================================
   Liquid Glass — refractive navbar backdrop
   --------------------------------------------------------------------------
   Real refraction, not just blur: the backdrop is bent through an SVG
   displacement filter built from feTurbulence + feDisplacementMap, with the
   RGB channels displaced at slightly different strengths so colour fringes
   appear along the rim (chromatic dispersion).

   Two filters are generated:
     #lg-core  -> gentle lens for the centre of the glass
     #lg-edge  -> strong lens for the rim band (see --lg-splay in the CSS)

   Public API (console):
     LiquidGlass.tune()                 open/close the tuning panel
     LiquidGlass.set({ refraction: 40 }) update a subset of the settings
     LiquidGlass.settings               current values (read-only copy)
     LiquidGlass.reset()

   Settings:
     light       0..1    tint + specular rim intensity
     refraction  4..60   displacement strength (px)
     depth       0..3    lens smoothness / "thickness"
     dispersion  0..24   RGB split at the rim
     frost       0..24   centre blur (px)
     splay       2..28   refractive edge band width (px)
   ========================================================================== */
(() => {
  const SVG_NS = 'http://www.w3.org/2000/svg';

  const DEFAULTS = {
    light: 0.9,
    refraction: 26,
    depth: 1,
    dispersion: 6,
    frost: 10,
    splay: 12,
  };

  // scale = refraction * spread * depth-response
  const FILTERS = [
    { id: 'lg-core', spread: 0.16, blur: 1.6 },
    { id: 'lg-edge', spread: 1, blur: 0.9 },
  ];

  const settings = { ...DEFAULTS };
  const refs = {}; // filter id -> { noise, smooth, red, cyan }

  const svg = document.createElementNS(SVG_NS, 'svg');
  svg.setAttribute('aria-hidden', 'true');
  svg.setAttribute('width', '0');
  svg.setAttribute('height', '0');
  svg.style.cssText = 'position:absolute;width:0;height:0;overflow:hidden;pointer-events:none';
  const defs = document.createElementNS(SVG_NS, 'defs');
  svg.appendChild(defs);

  const node = (name, attrs) => {
    const el = document.createElementNS(SVG_NS, name);
    Object.entries(attrs || {}).forEach(([k, v]) => el.setAttribute(k, v));
    return el;
  };

  const RED = '1 0 0 0 0  0 0 0 0 0  0 0 0 0 0  0 0 0 1 0';
  const CYAN = '0 0 0 0 0  0 1 0 0 0  0 0 1 0 0  0 0 0 1 0';

  FILTERS.forEach(({ id }) => {
    const filter = node('filter', {
      id,
      // Generous region so displaced pixels can be sampled from outside the box.
      x: '-25%',
      y: '-60%',
      width: '150%',
      height: '220%',
      'color-interpolation-filters': 'sRGB',
    });

    const noise = node('feTurbulence', {
      type: 'fractalNoise',
      baseFrequency: '0.008 0.03',
      numOctaves: '1',
      seed: '7',
      stitchTiles: 'stitch',
      result: `${id}-noise`,
    });

    const smooth = node('feGaussianBlur', {
      in: `${id}-noise`,
      stdDeviation: '2',
      result: `${id}-map`,
    });

    const red = node('feDisplacementMap', {
      in: 'SourceGraphic',
      in2: `${id}-map`,
      scale: '20',
      xChannelSelector: 'R',
      yChannelSelector: 'G',
      result: `${id}-warp-red`,
    });

    const redOnly = node('feColorMatrix', {
      in: `${id}-warp-red`,
      type: 'matrix',
      values: RED,
      result: `${id}-red`,
    });

    const cyan = node('feDisplacementMap', {
      in: 'SourceGraphic',
      in2: `${id}-map`,
      scale: '20',
      xChannelSelector: 'R',
      yChannelSelector: 'G',
      result: `${id}-warp-cyan`,
    });

    const cyanOnly = node('feColorMatrix', {
      in: `${id}-warp-cyan`,
      type: 'matrix',
      values: CYAN,
      result: `${id}-cyan`,
    });

    const blend = node('feBlend', {
      in: `${id}-red`,
      in2: `${id}-cyan`,
      mode: 'screen',
    });

    [noise, smooth, red, redOnly, cyan, cyanOnly, blend].forEach((n) => filter.appendChild(n));
    defs.appendChild(filter);
    refs[id] = { noise, smooth, red, cyan };
  });

  document.body.appendChild(svg);

  const targets = () => Array.from(document.querySelectorAll('.liquid-glass'));

  function apply(next) {
    Object.assign(settings, next || {});

    const s = settings;

    targets().forEach((el) => {
      el.style.setProperty('--lg-light', s.light);
      el.style.setProperty('--lg-frost', `${s.frost}px`);
      el.style.setProperty('--lg-splay', `${s.splay}px`);
      el.style.setProperty('--lg-depth', s.depth);
    });

    // Lens map: "deep" glass reads as a smoother, wider bulge.
    const smoothness = (1.4 + s.depth * 2.2).toFixed(2);
    const freqY = (0.03 / (0.7 + s.depth * 0.3)).toFixed(4);

    FILTERS.forEach(({ id, spread, blur }) => {
      const r = refs[id];
      if (!r) return;
      const base = s.refraction * spread;
      r.smooth.setAttribute('stdDeviation', (Number(smoothness) * blur).toFixed(2));
      r.noise.setAttribute('baseFrequency', `0.008 ${freqY}`);
      // Chromatic dispersion: warp red further than cyan.
      r.red.setAttribute('scale', (base * (1 + s.dispersion / 90)).toFixed(2));
      r.cyan.setAttribute('scale', (base * (1 - s.dispersion / 90)).toFixed(2));
    });

    panelSync();
  }

  /* ---------------------------- tuner panel ---------------------------- */

  const ROWS = [
    { key: 'light', label: 'Light', min: 0, max: 1, step: 0.05 },
    { key: 'refraction', label: 'Refraction', min: 4, max: 60, step: 1, unit: 'px' },
    { key: 'depth', label: 'Depth', min: 0, max: 3, step: 0.05 },
    { key: 'dispersion', label: 'Dispersion', min: 0, max: 24, step: 0.5 },
    { key: 'frost', label: 'Frost', min: 0, max: 24, step: 1, unit: 'px' },
    { key: 'splay', label: 'Splay', min: 2, max: 28, step: 1, unit: 'px' },
  ];

  let panel = null;
  const inputs = {};

  function panelSync() {
    if (!panel) return;
    ROWS.forEach(({ key }) => {
      const input = inputs[key];
      if (!input) return;
      input.value = settings[key];
      input.nextElementSibling.textContent =
        `${Number(settings[key]).toFixed(key === 'light' || key === 'depth' ? 2 : 0)}${ROWS.find((r) => r.key === key).unit || ''}`;
    });
  }

  function buildPanel() {
    panel = document.createElement('div');
    panel.className = 'lg-tuner';
    panel.hidden = true;
    panel.setAttribute('role', 'group');
    panel.setAttribute('aria-label', 'Liquid Glass settings');

    const head = document.createElement('div');
    head.className = 'lg-tuner__head';
    head.innerHTML = '<span>Liquid Glass</span><span>⌥G</span>';
    panel.appendChild(head);

    ROWS.forEach((row) => {
      const wrap = document.createElement('div');
      wrap.className = 'lg-tuner__row';
      const label = document.createElement('label');
      label.textContent = row.label;
      label.setAttribute('for', `lg-${row.key}`);
      const out = document.createElement('output');
      const input = document.createElement('input');
      input.type = 'range';
      input.id = `lg-${row.key}`;
      input.min = row.min;
      input.max = row.max;
      input.step = row.step;
      input.value = settings[row.key];
      input.addEventListener('input', () => {
        apply({ [row.key]: Number(input.value) });
      });
      inputs[row.key] = input;
      wrap.append(label, out, input);
      panel.appendChild(wrap);
    });

    const foot = document.createElement('div');
    foot.className = 'lg-tuner__foot';
    const reset = document.createElement('button');
    reset.type = 'button';
    reset.textContent = 'Reset';
    reset.addEventListener('click', () => apply({ ...DEFAULTS }));
    const copy = document.createElement('button');
    copy.type = 'button';
    copy.textContent = 'Copy settings';
    copy.addEventListener('click', () => {
      const text = JSON.stringify(settings, null, 2);
      navigator.clipboard?.writeText(text).then(() => { copy.textContent = 'Copied'; setTimeout(() => { copy.textContent = 'Copy settings'; }, 1200); });
    });
    foot.append(reset, copy);
    panel.appendChild(foot);

    document.body.appendChild(panel);
    panelSync();
  }

  const tune = () => {
    if (!panel) buildPanel();
    panel.hidden = !panel.hidden;
    return panel.hidden ? 'closed' : 'open';
  };

  document.addEventListener('keydown', (e) => {
    if (e.altKey && (e.key === 'g' || e.key === 'G')) {
      e.preventDefault();
      tune();
    }
  });

  apply(DEFAULTS);

  if (new URLSearchParams(location.search).has('glass')) {
    requestAnimationFrame(() => tune());
  }

  window.LiquidGlass = {
    get settings() { return { ...settings }; },
    set: (patch) => apply(patch),
    tune,
    reset: () => apply({ ...DEFAULTS }),
  };
})();
