/* ==========================================================================
   Liquid Glass — refractive navbar backdrop
   --------------------------------------------------------------------------
   Real refraction, not just blur: a single SVG filter (#lg-glass) is attached
   to the glass pseudo-element with `filter: url(#lg-glass)`. It first blurs
   the backdrop (backdrop-filter on the same element), then bends the result
   with feTurbulence + feDisplacementMap, displacing the red and cyan channels
   at slightly different strengths so colour fringes appear at the rim.

   Public API (console):
     LiquidGlass.tune()                 open/close the tuning panel
     LiquidGlass.set({ refraction: 40 }) update a subset of the settings
     LiquidGlass.settings               current values (read-only copy)
     LiquidGlass.reset()

   Settings:
     light       0..1    tint + specular intensity
     refraction  4..60   displacement strength (px)
     depth       0..3    lens smoothness / "thickness"
     dispersion  0..24   RGB split at the rim
     frost       0..24   backdrop blur (px)
     splay       2..28   specular rim thickness (px)
   ========================================================================== */
(() => {
  const SVG_NS = 'http://www.w3.org/2000/svg';

  const DEFAULTS = {
    light: 0.7,
    refraction: 22,
    depth: 1.2,
    dispersion: 6,
    frost: 10,
    splay: 2,
  };

  // scale = refraction * spread * depth-response
  const ID = 'lg-glass';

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

  /* feTurbulence is regenerated every frame and is far too slow here. Bake a
     smooth two-channel noise map once into a canvas PNG; feImage then reads it
     as the displacement map (R = x offset, G = y offset, 128 = no offset). */
  function makeNoiseMap(size = 320) {
    const canvas = document.createElement('canvas');
    canvas.width = size;
    canvas.height = size;
    const ctx = canvas.getContext('2d');
    const img = ctx.createImageData(size, size);

    const field = (cells, seed) => {
      const grid = new Float32Array((cells + 1) * (cells + 1));
      let s = seed >>> 0;
      for (let i = 0; i < grid.length; i++) {
        s = (s * 1664525 + 1013904223) >>> 0;
        grid[i] = s / 4294967295;
      }
      return (x, y) => {
        const gx = (x / size) * cells;
        const gy = (y / size) * cells;
        const x0 = Math.floor(gx);
        const y0 = Math.floor(gy);
        const tx = gx - x0;
        const ty = gy - y0;
        const sx = tx * tx * (3 - 2 * tx);
        const sy = ty * ty * (3 - 2 * ty);
        const i00 = y0 * (cells + 1) + x0;
        const top = grid[i00] + (grid[i00 + 1] - grid[i00]) * sx;
        const bot = grid[i00 + cells + 1] + (grid[i00 + cells + 2] - grid[i00 + cells + 1]) * sx;
        return top + (bot - top) * sy;
      };
    };

    const fx = field(6, 11);
    const fy = field(6, 29);
    const fx2 = field(16, 47);
    const fy2 = field(16, 73);

    for (let y = 0; y < size; y++) {
      for (let x = 0; x < size; x++) {
        const i = (y * size + x) * 4;
        img.data[i] = (fx(x, y) * 0.72 + fx2(x, y) * 0.28) * 255;
        img.data[i + 1] = (fy(x, y) * 0.72 + fy2(x, y) * 0.28) * 255;
        img.data[i + 2] = 128;
        img.data[i + 3] = 255;
      }
    }

    ctx.putImageData(img, 0, 0);
    return canvas.toDataURL('image/png');
  }

  const NOISE_SIZE = 320;
  const NOISE_URL = makeNoiseMap(NOISE_SIZE);

  {
    const filter = node('filter', {
      id: ID,
      // Region is wider than the element so the warp can sample its surroundings.
      x: '-30%',
      y: '-60%',
      width: '160%',
      height: '220%',
      'color-interpolation-filters': 'sRGB',
    });

    const map = node('feImage', {
      href: NOISE_URL,
      'xlink:href': NOISE_URL,
      x: '0',
      y: '0',
      width: String(NOISE_SIZE),
      height: String(NOISE_SIZE),
      preserveAspectRatio: 'none',
      result: `${ID}-tile`,
    });

    // Repeat the tile at 1:1 so a wide navbar gets the same noise grain
    // instead of a stretched band.
    const tile = node('feTile', {
      in: `${ID}-tile`,
      result: `${ID}-map`,
    });

    const red = node('feDisplacementMap', {
      in: 'SourceGraphic',
      in2: `${ID}-map`,
      scale: '20',
      xChannelSelector: 'R',
      yChannelSelector: 'G',
      result: `${ID}-warp-red`,
    });

    const redOnly = node('feColorMatrix', {
      in: `${ID}-warp-red`,
      type: 'matrix',
      values: RED,
      result: `${ID}-red`,
    });

    const cyan = node('feDisplacementMap', {
      in: 'SourceGraphic',
      in2: `${ID}-map`,
      scale: '20',
      xChannelSelector: 'R',
      yChannelSelector: 'G',
      result: `${ID}-warp-cyan`,
    });

    const cyanOnly = node('feColorMatrix', {
      in: `${ID}-warp-cyan`,
      type: 'matrix',
      values: CYAN,
      result: `${ID}-cyan`,
    });

    const blend = node('feBlend', {
      in: `${ID}-red`,
      in2: `${ID}-cyan`,
      mode: 'screen',
    });

    [map, tile, red, redOnly, cyan, cyanOnly, blend].forEach((n) => filter.appendChild(n));
    defs.appendChild(filter);
    refs[ID] = { red, cyan };
  }

  document.body.appendChild(svg);

  const targets = () => Array.from(document.querySelectorAll('.liquid-glass'));

  /* Tone switching: a nav floating over a dark section needs light text and
     vice versa. Sample the background actually painted under the glass. */
  const toneTargets = () => Array.from(document.querySelectorAll('[data-lg-tone="auto"], [data-lg-tone-from]'));

  const parseColor = (value) => {
    const m = value && value.match(/rgba?\(([^)]+)\)/);
    if (!m) return null;
    const parts = m[1].split(/[\s,/]+/).filter(Boolean).map(Number);
    return { r: parts[0], g: parts[1], b: parts[2], a: parts[3] === undefined ? 1 : parts[3] };
  };

  function toneAt(x, y) {
    const stack = document.elementsFromPoint(x, y);
    for (const el of stack) {
      if (el.closest('.liquid-glass')) continue;
      let node = el;
      while (node && node !== document.body && node !== document.documentElement) {
        if (node.tagName === 'IMG') return 'dark';
        const bg = parseColor(getComputedStyle(node).backgroundColor);
        if (bg && bg.a > 0.5) {
          const lum = (0.2126 * bg.r + 0.7152 * bg.g + 0.0722 * bg.b) / 255;
          return lum < 0.5 ? 'dark' : 'light';
        }
        node = node.parentElement;
      }
    }
    return 'light';
  }

  let toneQueued = false;

  function syncTone() {
    if (toneQueued) return;
    toneQueued = true;
    requestAnimationFrame(() => {
      toneQueued = false;
      toneTargets().forEach((el) => {
        const r = el.getBoundingClientRect();
        // Sample just below the glass: that is the content about to scroll
        // under it, and it avoids hitting the nav's own wrapper.
        const sampleY = Math.min(window.innerHeight - 1, r.bottom + 8);
        const tone = toneAt(r.left + r.width / 2, sampleY);
        el.classList.toggle('is-on-dark', tone === 'dark');
      });
    });
  }

  function apply(next) {
    Object.assign(settings, next || {});

    const s = settings;

    targets().forEach((el) => {
      // Per-element presets win over the global tuner (e.g. the app header bar).
      const light = el.dataset.lgLight !== undefined ? Number(el.dataset.lgLight) : s.light;
      const frost = el.dataset.lgFrost !== undefined ? Number(el.dataset.lgFrost) : s.frost;
      el.style.setProperty('--lg-light', light);
      el.style.setProperty('--lg-frost', `${frost}px`);
      el.style.setProperty('--lg-splay', `${s.splay}px`);
      el.style.setProperty('--lg-depth', s.depth);
    });

    const r = refs[ID];
    if (r) {
      // "depth" reads as a thicker lens; "dispersion" splits red from cyan.
      const base = s.refraction * (0.7 + s.depth * 0.25);
      r.red.setAttribute('scale', (base * (1 + s.dispersion / 90)).toFixed(2));
      r.cyan.setAttribute('scale', (base * (1 - s.dispersion / 90)).toFixed(2));
    }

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
  const outputs = {};

  const format = (key, value) => {
    const row = ROWS.find((r) => r.key === key);
    const digits = row.step < 1 ? (row.step < 0.1 ? 2 : 1) : 0;
    return `${Number(value).toFixed(digits)}${row.unit || ''}`;
  };

  function panelSync() {
    if (!panel) return;
    ROWS.forEach(({ key }) => {
      const input = inputs[key];
      if (!input) return;
      input.value = settings[key];
      outputs[key].textContent = format(key, settings[key]);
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
      outputs[row.key] = out;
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
  syncTone();
  addEventListener('scroll', syncTone, { passive: true });
  addEventListener('resize', syncTone);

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
