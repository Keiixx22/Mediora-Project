import {
  BufferGeometry, Euler, Float32BufferAttribute, MathUtils, MeshBasicMaterial,
  Quaternion, SRGBColorSpace, TextureLoader, Vector3,
} from 'three';
import { mesh } from './model.js';

const { smoothstep } = MathUtils;
const size = 1254;

// Landmarks on mediora-host.webp, in source pixels. Each column runs through
// the upper and lower rim of the opening, then their meeting point at rest.
const eyes = [
  [549, 243, 243, 243], [557, 239, 242, 244], [565, 234, 242, 245],
  [574, 231, 243, 246], [581, 230, 244, 246], [589, 231, 244, 246],
  [597, 235, 243, 245], [604, 239, 243, 244], [609, 244, 244, 244],
  [660, 240, 240, 240], [667, 233, 238, 239], [675, 227, 238, 240],
  [683, 224, 238, 240], [690, 223, 237, 239], [698, 225, 235, 238],
  [706, 229, 234, 236], [714, 233, 233, 233],
];
const lips = [
  [587, 334, 334, 342], [594, 336, 343, 343], [603, 338, 346, 344],
  [612, 338, 348, 345], [626, 340, 351, 345], [640, 340, 352, 346],
  [654, 338, 350, 345], [666, 336, 347, 343], [678, 334, 344, 342],
  [687, 331, 339, 340], [694, 328, 328, 339],
];

// Model the rounded head, eye sockets and nose in the portrait's coordinates.
// The origin of the nod is at the neck, behind the jaw, not the image centre.
function depth(x, y) {
  const dome = (cx, cy, rx, ry) => Math.sqrt(Math.max(0, 1 - ((x - cx) / rx) ** 2 - ((y - cy) / ry) ** 2));
  const head = 125 * dome(632, 221, 160, 217) + 31 * dome(637, 260, 31, 56)
    - 10 * (dome(581, 236, 44, 28) + dome(687, 230, 44, 28));
  return head + 68 * dome(626, 758, 443, 437) - 120;
}

function portrait() {
  const positions = [], uvs = [], indices = [], relax = [], blink = [], nod = [];
  const neck = new Vector3(8, 262, -119);
  const tilt = new Quaternion().setFromEuler(new Euler(.071, 0, -.018, 'ZXY'));
  const point = new Vector3(), turned = new Vector3();
  // Give the eyes and lips their own edge loops, with a coarser mesh for the uniform.
  const columns = new Set([0, 185, 305, 400, 460, 488, 510, 530, 730, 752, 780, 805, 872, 960, 1090, size]);
  for (const [x] of [...eyes, ...lips]) columns.add(x);

  let previous;
  for (const x of [...columns].sort((a, b) => a - b)) {
    const rows = [];
    function vertex(y, { closeLids = 0, closeLips = 0, inset = false, start = false } = {}) {
      const z = depth(x, y) - (inset ? 13 : 0);
      point.set(x - size / 2, size / 2 - y, z);
      const index = positions.length / 3;
      positions.push(point.x, point.y, point.z);
      uvs.push(x / size, 1 - y / size);

      // Mouth corners move in and down as the cheeks relax. The teeth and
      // irises sit on recessed surfaces and never move with the lips or lids.
      const side = x - 640;
      const pull = inset ? 0 : smoothstep(y, 270, 331) * (1 - smoothstep(y, 350, 407))
        * (1 - smoothstep(Math.abs(side), 49, 103));
      const cheek = smoothstep(y, 243, 268) * (1 - smoothstep(y, 284, 325))
        * (1 - smoothstep(Math.abs(Math.abs(side) - 60), 9, 52));
      relax.push(-side * .19 * pull, -closeLips - 4 * cheek, 3 * pull - 3 * cheek);
      blink.push(0, -closeLids, .3 * Math.abs(closeLids));

      const weight = 1 - smoothstep(y, 373, 500);
      turned.copy(point).sub(neck).applyQuaternion(tilt).add(neck).sub(point).multiplyScalar(weight);
      nod.push(turned.x, turned.y, turned.z);

      const row = rows.length;
      if (previous && row && !start) {
        indices.push(previous[row - 1], previous[row], index, previous[row - 1], index, index - 1);
      }
      rows.push(index);
    }

    function opening(contour, eye) {
      const right = contour.findIndex(p => p[0] >= x);
      const [x2, ...b] = contour[right] ?? contour[contour.length - 1];
      const [x1, ...a] = right > 0 ? contour[right - 1] : [x2, ...b];
      const mix = x2 === x1 ? 1 : (x - x1) / (x2 - x1);
      const [top, bottom, seam] = b.map((v, i) => MathUtils.lerp(a[i], v, mix));
      const falloff = eye ? 1 : 1 - smoothstep(Math.abs(x - 640), 54, 96);
      function rim(y, delta, start = false) {
        vertex(y, eye ? { closeLids: delta, start } : { closeLips: delta * falloff, start });
      }
      rim(top - 7, (seam - top) * .88);
      // Let the upper rim overlap slightly to seal the seam in perspective.
      const overlap = Math.min(1, (bottom - top) * .15);
      rim(top - overlap, seam - top + 2 * overlap);
      // A separate strip bridges the gap behind each pair of moving rims.
      vertex(top - 2, { inset: true, start: true });
      vertex((top + bottom) / 2, { inset: true });
      vertex(bottom + 2, { inset: true });
      rim(bottom + overlap, seam - bottom - overlap, true);
      rim(bottom + 8, (seam - bottom) * .68);
    }

    for (const y of [0, 40, 90, 145, 182, 207]) vertex(y);
    opening(eyes, true);
    for (const y of [265, 287, 307]) vertex(y);
    opening(lips, false);
    for (const y of [379, 405, 422, 447, 474, 505, 560, 670, 785, 900, 1050, size]) vertex(y);
    previous = rows;
  }
  const geometry = new BufferGeometry();
  geometry.setIndex(indices);
  geometry.setAttribute('position', new Float32BufferAttribute(positions, 3));
  geometry.setAttribute('uv', new Float32BufferAttribute(uvs, 2));
  geometry.morphTargetsRelative = true;
  geometry.morphAttributes.position = [relax, blink, nod].map(data => new Float32BufferAttribute(data, 3));
  return geometry;
}

export async function receptionist(inside) {
  const map = await new TextureLoader().loadAsync(new URL('../images/mediora-host.webp', import.meta.url).href);
  map.colorSpace = SRGBColorSpace;
  const material = new MeshBasicMaterial({ map, transparent: true, alphaTest: .1 });
  const host = mesh(inside, portrait(), material, 0, 1.342, -2.44);
  host.scale.set(.769 / size, .754 / size, .754 / size);
  host.morphTargetInfluences[0] = 1;
  return host.morphTargetInfluences;
}

// Only the approach is scroll-driven. Once she notices the visitor, the
// greeting plays in real time, even if scrolling stops in the middle.
export function greeting(weights, draw) {
  let greeted = false, active = false, frame, timer, arrival, nextBlink, lastDraw = 0;

  function rest() {
    timer = setTimeout(() => {
      nextBlink = performance.now();
      frame = requestAnimationFrame(animate);
    }, 3300 + Math.random() * 3400);
  }

  function animate(now) {
    const elapsed = now - arrival;
    const blink = now - nextBlink;
    const finished = elapsed >= 1080 && blink >= 285;
    weights[0] = 1 - smoothstep(elapsed, 220, 1080);
    weights[1] = smoothstep(blink, 0, 89) - smoothstep(blink, 125, 285);
    weights[2] = smoothstep(elapsed, 35, 355) - smoothstep(elapsed, 355, 1010);
    // Camera updates already draw the pose. Limit extra renders on fast displays.
    if (finished || now - lastDraw >= 15) {
      lastDraw = now;
      draw();
    }
    if (finished) rest();
    else frame = requestAnimationFrame(animate);
  }

  return (progress, visible) => {
    lastDraw = performance.now();
    // Separate entry and reset points prevent repeated nods near the threshold.
    if (progress < .68) greeted = false;
    const atDesk = visible && progress >= (active ? .74 : .80);
    if (!atDesk) {
      if (active) {
        cancelAnimationFrame(frame);
        clearTimeout(timer);
      }
      active = false;
      weights[0] = greeted ? 1 - smoothstep(progress, .68, .74) : 1;
      weights[1] = weights[2] = 0;
    } else if (!active) {
      active = true;
      if (greeted) {
        weights[0] = 0;
        rest();
        return;
      }
      greeted = true;
      arrival = lastDraw;
      nextBlink = arrival + 175;
      frame = requestAnimationFrame(animate);
    }
  };
}
