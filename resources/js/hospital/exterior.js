import { DoubleSide, ExtrudeGeometry, Mesh, MeshBasicMaterial, RingGeometry, Shape, Vector2 } from 'three';
import { aqua, mesh, batch, box, cross, cylinder, group, ink, oval, shade, sign, surface, teal, unlit, white } from './model.js';
import { bronze, metal, pavement } from './finishes.js';
import { shrub, trees } from './landscape.js';

const trim = '#b0c0c3', dark = '#203d49';
const light = unlit('#ffebbf');

// Recess the curtain wall behind cladding, with an insulated spandrel at
// each floor, aluminium mullions and external sun shades.
function wing(root, x, z, w, d, floors, crown, glass) {
  const wall = group(root, x, 3.5, z);
  const pitch = 1.78;
  const height = floors * pitch;
  box(wall, white, 0, .07, 0, w, .47, d, .062);
  for (let i = 0; i < floors; i++) {
    const y = i * pitch;
    box(wall, dark, 0, y + .91, 0, w - .45, 1.59, d - .45, .053);
    for (const side of [false, true]) {
      const face = group(wall, 0, y, 0);
      if (side) face.rotation.y = Math.PI / 2;
      const long = side ? d : w, front = (side ? w : d) / 2 - .207;
      const count = Math.ceil((long - .52) / .78);
      const width = (long - .52) / count;
      surface(face, glass, 0, .928, front, long - .465, 1.315);
      for (let j = 0; j <= count; j++) {
        const center = width * (j - count / 2);
        box(face, '#435d66', center, .935, front + .023, .033, 1.34, .058);
        if (j % 3 === 0 && j !== 0 && j !== count) {
          box(face, '#c8d4d5', center, .882, front + .066, .047, 1.414, .16);
        }
      }
      box(face, dark, 0, 1.514, front + .017, long - .49, .044, .048);
      box(face, trim, 0, .28, front + .028, long - .48, .055, .074);
    }
    box(wall, trim, 0, y + 1.626, 0, w - .077, .109, d - .077, .024);
    box(wall, white, 0, y + pitch + .04, 0, w, .36, d, .042);
    box(wall, '#d8e4e7', 0, y + pitch + .206, 0, w + .046, .043, d + .046, .019);
  }

  const roof = height + crown;
  box(wall, white, 0, height + crown / 2, 0, w, crown, d, .078);
  box(wall, '#899da4', 0, roof, 0, w - .36, .045, d - .36);
  for (const s of [-1, 1]) {
    box(wall, white, s * (w / 2 - .073), roof + .061, 0, .139, .125, d - .027);
    box(wall, white, 0, roof + .061, s * (d / 2 - .073), w - .16, .125, .139);
  }
  return group(wall, 0, roof, 0);
}

function coolingUnit(roof, x, z) {
  box(roof, '#ebf5f6', x, .32, z, 1.65, .6, 1.08, .075);
  for (const dx of [-.39, .39]) {
    cylinder(roof, '#6792a4', x + dx, .635, z, .32, .04);
    cylinder(roof, trim, x + dx, .66, z, .12, .04);
  }
  for (let i = 0; i < 4; i++) box(roof, '#98b6bf', x, .17 + .093 * i, z + .55, 1.34, .035, .025);
}

function towers(root, glass) {
  const sway = [], lights = [];
  const roof = wing(root, -1.55, -1.56, 9.7, 7.7, 4, 2.03, glass);
  cross(roof, teal, -3, -1, 3.99, 1.42, .19);
  sign(roof, 'MEDIORA', '#afbec0', 1.083, -1.067, 3.867, 5.18, 1, 700);
  sign(roof, 'MEDIORA', '#115964', 1.031, -1.02, 3.931, 5.18, 1, 700);
  for (const x of [-4.04, -1.992, .018, 2.048, 4.041]) {
    box(roof, '#cfdbdc', x, -1.017, 3.851, .018, 1.942, .012);
  }
  const east = group(roof, 4.85, -1.08, -.75);
  east.rotation.y = Math.PI / 2;
  box(east, teal, 0, -1.49, .04, 2.32, 4.89, .25, .035);
  cross(east, white, 0, -.58, .224, 1.44, .145);

  // Helipad and rooftop mechanical equipment.
  cylinder(roof, white, -.94, .12, .09, 2.96, .22, 2.96, 64);
  cylinder(roof, '#4c7977', -.94, .24, .09, 2.82, .03, 2.82, 64);
  cylinder(roof, white, -.94, .26, .09, 2.41, .025, 2.41, 64);
  cylinder(roof, '#446f6b', -.94, .28, .09, 2.28, .03, 2.28, 64);
  for (const dx of [-.76, .76]) box(roof, white, -.94 + dx, .305, .09, .354, .025, 2.61);
  box(roof, white, -.94, .31, .09, 1.55, .025, .352);
  // Slow outward pulse ring on the helipad.
  const ringMaterial = new MeshBasicMaterial({ color: '#5fe3d6', transparent: true, opacity: 0, side: DoubleSide, depthWrite: false });
  const ring = new Mesh(new RingGeometry(2.5, 2.72, 64), ringMaterial);
  ring.rotation.x = -Math.PI / 2;
  ring.position.set(-.94, .352, .09);
  roof.add(ring);
  lights.push(time => {
    const p = (time % 2.8) / 2.8;
    ring.scale.setScalar(1 + .45 * p);
    ringMaterial.opacity = .55 * (1 - p) * (1 - p);
  });
  for (const z of [-2.18, -.87]) coolingUnit(roof, 3.1, z);
  for (let i = 0; i < 16; i++) {
    const angle = Math.PI * i / 8;
    const x = -.94 + 2.747 * Math.cos(angle), z = .09 + 2.747 * Math.sin(angle);
    cylinder(roof, '#415657', x, .332, z, .046, .171, .057, 8);
    oval(roof, light, x, .436, z, .057);
  }
  cylinder(roof, white, 3.7, 1.2, 2.35, .047, 2.4);
  oval(roof, '#ff6c4c', 3.7, 2.41, 2.35, .105);
  // Pulsing aviation beacon on the roof mast.
  const beaconMaterial = new MeshBasicMaterial({ color: '#ff7a55', transparent: true, opacity: .5 });
  const beacon = oval(roof, beaconMaterial, 3.7, 2.41, 2.35, .19);
  lights.push(time => {
    const b = Math.max(0, Math.sin(time * 2.2));
    beaconMaterial.opacity = .08 + .62 * b * b * b;
    beacon.scale.setScalar(.82 + .3 * b);
  });

  const right = wing(root, 6.01, -.58, 5.68, 8.55, 2, .69, glass);
  const left = wing(root, -7.38, -1.88, 3.64, 6.9, 2, .66, glass);
  coolingUnit(right, .48, -2.19);
  coolingUnit(right, .48, -.91);
  coolingUnit(left, -.35, -1.31);
  for (const x of [4.311, 7.481, -7.49]) {
    const z = x > 0 ? 3.842 : 1.718;
    for (let i = -2; i <= 2; i++) box(root, '#b39c7d', x + i * .141, 5.571, z, .049, 3.554, .234);
  }
  // Roof garden on the lower ward.
  box(right, white, 0, .18, 2.37, 4.14, .32, 1.04, .09);
  box(right, '#61ac8c', 0, .343, 2.37, 3.95, .035, .88);
  for (let i = -3; i <= 3; i++) {
    sway.push({ node: shrub(right, i * .53, .46, 2.38, i % 2 ? .367 : .432, i + 3), phase: i * .9, amount: .05 });
  }
  for (const x of [-2.03, 2.03]) {
    box(right, trim, x, .255, 1.35, .093, .50, .089);
    box(right, white, x, .53, 1.35, .115, .05, .104);
  }
  for (const x of [-8.83, -7.86, -6.89, 3.67, 5.25, 6.83, 8.4]) {
    box(root, white, x, 5.4, x > 0 ? 3.66 : 1.54, .096, 3.87, .32, .011);
  }
  for (const side of [-1, 1]) {
    const level = group(root, side * 6.1, 0, side > 0 ? 3.32 : 1.24);
    box(level, white, 0, 1.7, -3.6, 5.15, 3.4, 7.15, .18);
    box(level, dark, 0, 1.53, 0, 5.12, 3, .15);
    surface(level, glass, 0, 1.657, .101, 5.12, 2.627);
    for (let i = 0; i <= 5; i++) box(level, white, i - 2.5, 1.69, .173, .10, 3.37, .213);
    box(level, dark, 0, 2.52, .128, 5, .039, .041);
    for (let i = 0; i < 6; i++) {
      box(level, '#b79b73', -2.384 + i * .151, 1.646, .352, .071, 3.28, .218);
    }
    for (let j = 0; j < 6; j++) {
      box(level, dark, side * 2.57, 1.61, -j - .71, .08, 2.59, .9);
    }
  }
  return { sway, lights };
}

function portico(root, scene, windowGlass) {
  // Steel-framed porte-cochère, recessed skylight and continuous strip lighting.
  box(root, '#ced5d1', 0, 3.209, 3.999, 7.84, .521, 3.87, .061);
  box(root, '#153d42', 0, 3.23, 4.02, 7.924, .407, 3.93, .045);
  box(root, light, 0, 2.996, 4.02, 7.87, .042, 3.88, .014);
  box(root, '#417277', 0, 3.475, 4.09, 7.4, .038, 3.26);
  for (let i = -4; i <= 4; i++) box(root, trim, i * .82, 3.508, 4.09, .056, .048, 3.24);
  for (const z of [2.461, 4.09, 5.716]) box(root, trim, 0, 3.51, z, 7.413, .033, .041);
  sign(root, 'M A I N   E N T R A N C E', '#fffaf0', 0, 3.218, 5.992, 3.6, .305, 600);
  const doors = [];
  for (const side of [-1, 1]) {
    cylinder(root, metal, side * 3.35, 1.49, 5.43, .14, 3);
    cylinder(root, trim, side * 3.35, .17, 5.43, .16, .34);
    for (const dx of [1.43, 2.57]) cylinder(root, light, side * dx, 2.93, 4.67, .12, .04);
    box(root, ink, side * 1.68, 1.47, 2.84, .11, 2.97, .15);
    surface(root, windowGlass, side * 2.53, 1.45, 2.79, 1.63, 2.9);
    box(root, teal, side * 2.53, 1.05, 2.82, 1.64, .12, .035);

    const door = group(scene, side * .825, 0, 2.94);
    doors.push(door);
    surface(door, windowGlass, 0, 1.45, 0, 1.65, 2.9);
    box(door, bronze, 0, 1.127, .035, 1.65, .014, .015);
    for (const dx of [-.795, .795]) box(door, ink, dx, 1.46, 0, .06, 2.92, .09);
    for (const y of [.055, 2.8]) box(door, ink, 0, y, 0, 1.65, .1, .095);
    box(door, teal, 0, 1.05, .035, 1.65, .12, .015);
    cross(door, teal, 0, 1.49, .04, .257, .013);
    batch(door);
  }
  box(root, ink, 0, 2.89, 2.93, 3.57, .12, .24);
  box(root, light, 0, 2.91, 3.06, .32, .043, .025);
  return doors;
}

function ambulance(root) {
  const van = group(root, 6.381, 0, 6.89);
  const rubber = '#1d2931', stripe = '#007973', lens = '#c44132';
  shade(van, 0, .009, 0, 7.05, 3.33, .83);
  shade(van, -.21, .011, 0, 6.45, 2.24, .52);

  // Swept profile for the sloped bonnet, windscreen and long-wheelbase roof.
  function profile(color, outline, depth, radius) {
    const shape = new Shape(outline.map(p => new Vector2(...p)));
    const geometry = new ExtrudeGeometry(shape, { depth, bevelSegments: 3, bevelSize: radius, bevelThickness: radius });
    mesh(van, geometry, color, 0, 0, -depth / 2);
  }
  profile(white, [[-2.6,.49],[-2.6,.919],[-2.06,1.092],[-1.47,1.985],[-1.148,2.15],[2.3,2.15],[2.413,2],[2.431,.49]], 1.73, .113);
  profile('#203b48', [[-2.133,1.168],[-1.577,2.014],[-.728,2.014],[-.729,1.168]], 1.946, .019);
  box(van, white, -1.332, 2.042, 0, .508, .062, 1.91, .022);
  box(van, '#e5edef', -1.61, 2.077, 0, .14, .05, 1.93, .013);
  box(van, '#345568', -1.916, 1.589, 0, .03, 1.015, 1.712).rotation.z = -.58;
  box(van, rubber, -2.697, .742, 0, .05, .318, 1.262, .024);
  for (let i = 0; i < 4; i++) box(van, trim, -2.724, .65 + i * .061, 0, .018, .012, 1.19);
  box(van, rubber, -2.609, .469, 0, .26, .142, 1.935, .069);
  box(van, white, -2.747, .512, 0, .021, .117, .401);
  box(van, '#4b5359', -.904, 2.273, 0, .289, .077, 1.441, .03);
  box(van, lens, -.904, 2.359, 0, .261, .134, 1.438, .057);
  box(van, white, -.904, 2.36, 0, .269, .136, .517, .036);
  // Alternating emergency lamps on the roof light bar.
  const flashRed = new MeshBasicMaterial({ color: '#ff4b3a', transparent: true, opacity: .2 });
  const flashBlue = new MeshBasicMaterial({ color: '#2f9dff', transparent: true, opacity: .2 });
  oval(van, flashRed, -.904, 2.452, .43, .085, .075, .29);
  oval(van, flashBlue, -.904, 2.452, -.43, .085, .075, .29);
  box(van, white, 1.014, 2.291, 0, 1.038, .166, .837, .075);
  for (let i = -3; i <= 3; i++) box(van, trim, 1.01 + i * .094, 2.375, 0, .031, .008, .623);
  for (const side of [-1, 1]) {
    const z = side * .986;
    box(van, stripe, -.053, .958, z, 4.923, .151, .018);
    box(van, stripe, -.051, .839, z, 4.938, .036, .018);
    box(van, rubber, -.093, .51, z, 5.042, .068, .029);
    box(van, trim, -.652, 1.295, z, .014, 1.599, .016);
    box(van, rubber, -.877, 1.128, z, .178, .035, .037);
    box(van, rubber, -1.902, 1.312, side * 1.076, .082, .088, .24);
    box(van, rubber, -1.931, 1.401, side * 1.194, .13, .246, .14, .054);
    box(van, white, -1.846, 1.584, z, .048, 1.047, .053, .012).rotation.z = -.58;
    box(van, '#32505e', 1.53, 1.601, z, 1.312, .747, .035, .017);
    box(van, trim, 1.53, 1.601, z * 1.013, .018, .747, .03);
    box(van, lens, 2.42, 1.135, side * .941, .16, .541, .096, .046);
    cross(van, stripe, .053, 1.642, z * 1.016, .52, .035);
    if (side > 0) sign(van, 'AMBULANCE', stripe, .072, 1.221, 1.012, 1.038, .138);
    box(van, '#e4edf0', -2.675, .904, side * .744, .082, .188, .402, .04);
    box(van, light, -2.719, .917, side * .737, .014, .077, .327);
    box(van, '#e9a94c', -2.714, .872, side * .894, .025, .063, .082);
    for (const x of [-1.648, 1.541]) {
      cylinder(van, rubber, x, .397, z, .416, .15, .416, 32).rotation.x = Math.PI / 2;
      cylinder(van, '#d1d7da', x, .397, z * 1.087, .253, .039).rotation.x = Math.PI / 2;
      cylinder(van, '#667885', x, .397, z * 1.109, .094, .037).rotation.x = Math.PI / 2;
      for (let i = 0; i < 8; i++) {
        const angle = i * Math.PI / 4;
        cylinder(van, rubber, x + Math.cos(angle) * .168, .397 + Math.sin(angle) * .168, z * 1.109, .037, .018, .037, 7).rotation.x = Math.PI / 2;
      }
    }
  }
  return time => {
    const a = Math.max(0, Math.sin(time * 5.2));
    const b = Math.max(0, Math.sin(time * 5.2 + Math.PI));
    flashRed.opacity = .15 + .85 * a * a * a;
    flashBlue.opacity = .15 + .85 * b * b * b;
  };
}

function gardens(root) {
  box(root, '#b7dadd', 0, -.58, 0, 22.1, .5, 17.86, .08);
  box(root, '#eaf6f6', 0, -.3, 0, 22.25, .51, 18, .066);
  box(root, '#dae9e9', 0, -.063, 0, 21.86, .12, 17.54, .017);
  // Keep the road surface and its markings clearly separated from the ground
  // slab and from each other; millimetre gaps z-fight and flicker as the camera drifts.
  surface(root, pavement(false), 0, .02, 6.97, 21.86, 3.31).rotation.x = -Math.PI / 2;
  for (const z of [5.423, 8.542]) box(root, '#efddd0', 0, .05, z, 21.84, .004, .036);
  for (let i = -4; i <= 4; i++) box(root, '#9baeb3', i * .82, .012, 4.067, .009, .003, 2.49);
  for (let i = -6; i <= 6; i++) {
    if (Math.abs(i) >= 2) box(root, white, i * 1.63, .05, 7.19, .86, .006, .078);
  }
  for (let i = 0; i < 7; i++) box(root, white, 0, .05, 5.66 + i * .44, 2.72, .006, .24);
  for (const [x, z, w, d] of [[-7.22, 3.29, 6.74, 2.91], [7.27, 4.54, 6.3, 1.13], [-9.84, -2.66, 1.46, 9.95], [9.73, -1.78, 1.69, 11.94], [0, -6.99, 20.82, 2.44]]) {
    box(root, white, x, .071, z, w, .19, d, .09);
    box(root, '#709456', x, .173, z, w - .18, .09, d - .19, .044);
  }
  const sway = trees(root);
  for (let i = 0; i < 35; i++) {
    const right = i > 17;
    const radius = .26 + (i % 3) * .071;
    const leaves = shrub(root, right ? 4.65 + (i - 18) * .29 : -9.83 + i * .301, .333, right ? 4.67 : 4.013, radius, i);
    sway.push({ node: leaves, phase: i * .77, amount: .055 });
  }
  for (const x of [-6.07, 7.86]) {
    cylinder(root, ink, x, 1.51, 4.94, .052, 3.02);
    box(root, ink, x, 3, 5.21, .16, .11, .7, .046);
    box(root, white, x, 2.93, 5.38, .15, .045, .36);
  }
  for (const x of [-2.45, 2.45]) {
    cylinder(root, ink, x, .39, 5.39, .09, .78);
    cylinder(root, aqua, x, .67, 5.39, .095, .111);
  }
  shade(root, 0, .012, 2.27, 18.6, 6.24, .42);
  return { sway, ambulance: ambulance(root) };
}

export function exterior(scene, glass) {
  const outside = group(scene);
  const { sway, ambulance } = gardens(outside);
  const { sway: roofSway, lights } = towers(outside, glass.curtain);
  const doors = portico(outside, scene, glass.door);
  const swaying = sway.concat(roofSway);
  batch(outside);
  function animate(time) {
    for (const { node, phase, amount } of swaying) {
      node.rotation.z = Math.sin(time * .85 + phase) * amount;
      node.rotation.x = Math.cos(time * .68 + phase * 1.27) * amount * .6;
    }
    for (const light of lights) light(time);
    ambulance(time);
  }
  return { outside, doors, animate };
}
