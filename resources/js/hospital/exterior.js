import { MeshLambertMaterial } from 'three';
import { aqua, batch, box, cross, cylinder, group, ink, oval, rod, shade, sign, teal, unlit, white } from './model.js';

const trim = '#c3dde3', dark = '#186278', glass = '#6bd9e1';
const panes = ['#4fb3cc', '#91e6ef', '#7cd7e5', '#52c3d5', '#97e1ee'];

// Continuous ribbon windows with recessed spandrels, individual panes and mullions.
function wing(root, x, z, w, d, floors, crown) {
  const wall = group(root, x, 3.5, z);
  const pitch = 1.78;
  const height = floors * pitch;
  box(wall, white, 0, .07, 0, w, .54, d, .16);
  for (let i = 0; i < floors; i++) {
    const y = i * pitch;
    box(wall, dark, 0, y + .9, 0, w - .44, 1.45, d - .44, .24);
    for (const side of [false, true]) {
      const face = group(wall, 0, y, 0);
      if (side) face.rotation.y = Math.PI / 2;
      const long = side ? d : w, front = (side ? w : d) / 2 - .2;
      const count = Math.round(long / 1.09), width = (long - .86) / count;
      for (let j = 0; j < count; j++) {
        const center = width * (j - (count - 1) / 2);
        box(face, panes[(j * 3 + i) % 5], center, .92, front, width - .03, 1.16, .045).userData.baseLight = .22;
        box(face, '#b2ecf0', center - width / 2, .92, front + .03, .038, 1.24, .035);
      }
      box(face, '#26728a', 0, 1.44, front + .025, long - .8, .15, .05);
      box(face, trim, 0, .37, front + .03, long - .82, .045, .06);
    }
    box(wall, trim, 0, y + 1.61, 0, w - .08, .18, d - .08, .08);
    box(wall, white, 0, y + pitch + .03, 0, w, .5, d, .19);
  }
  const roof = height + crown;
  box(wall, white, 0, height + crown / 2, 0, w, crown, d, .2);
  box(wall, trim, 0, roof, 0, w - .62, .045, d - .62, .02);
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

function towers(root) {
  const roof = wing(root, -1.55, -1.56, 9.7, 7.7, 4, 2.03);
  cross(roof, teal, -3, -1, 3.99, 1.64, .32);
  sign(roof, 'MEDIORA', '#087c83', 1.04, -.97, 3.87, 5.52, 1.13);
  const east = group(roof, 4.85, -1.08, -.75);
  east.rotation.y = Math.PI / 2;
  box(east, teal, 0, -1.49, .04, 2.66, 4.84, .32, .15);
  cross(east, white, 0, -.58, .3, 1.74, .23);

  // Helipad and rooftop mechanical equipment.
  cylinder(roof, white, -.94, .12, .09, 2.96, .22, 2.96, 64);
  cylinder(roof, '#20aaa9', -.94, .24, .09, 2.82, .03, 2.82, 64);
  cylinder(roof, white, -.94, .26, .09, 2.41, .025, 2.41, 64);
  cylinder(roof, teal, -.94, .28, .09, 2.28, .03, 2.28, 64);
  for (const dx of [-.76, .76]) box(roof, white, -.94 + dx, .305, .09, .53, .025, 2.62);
  box(roof, white, -.94, .31, .09, 1.55, .025, .51);
  for (const z of [-2.18, -.87]) coolingUnit(roof, 3.1, z);
  cylinder(roof, white, 3.7, 1.2, 2.35, .047, 2.4);
  oval(roof, '#ff6c4c', 3.7, 2.41, 2.35, .105);

  const right = wing(root, 6.01, -.58, 5.68, 8.55, 2, .69);
  const left = wing(root, -7.38, -1.88, 3.64, 6.9, 2, .66);
  coolingUnit(right, .48, -2.19);
  coolingUnit(right, .48, -.91);
  coolingUnit(left, -.35, -1.31);
  // Roof garden on the lower ward.
  box(right, white, 0, .18, 2.37, 4.14, .32, 1.04, .09);
  box(right, '#61ac8c', 0, .343, 2.37, 3.95, .035, .88);
  for (let i = -3; i <= 3; i++) {
    oval(right, i % 2 ? '#95d876' : '#4dbd92', i * .53, .43, 2.38, .385, i % 2 ? .38 : .54, .354);
  }
  for (const x of [-2.03, 2.03]) {
    box(right, trim, x, .255, 1.35, .093, .50, .089);
    box(right, white, x, .53, 1.35, .115, .05, .104);
  }
  for (const x of [-8.83, -7.86, -6.89, 3.67, 5.25, 6.83, 8.4]) {
    box(root, white, x, 5.4, x > 0 ? 3.66 : 1.54, .16, 3.87, .29, .06);
  }
  for (const side of [-1, 1]) {
    const level = group(root, side * 6.1, 0, side > 0 ? 3.32 : 1.24);
    box(level, white, 0, 1.7, -3.6, 5.15, 3.4, 7.15, .18);
    box(level, dark, 0, 1.53, 0, 5.12, 3, .15);
    for (let i = 0; i < 5; i++) {
      box(level, panes[i], (i - 2), 1.65, .09, .94, 2.58, .06).userData.baseLight = .26;
      box(level, white, (i - 2.5), 1.69, .2, .12, 3.37, .22);
    }
    for (let j = 0; j < 6; j++) {
      box(level, dark, side * 2.57, 1.61, -j - .71, .08, 2.59, .9);
    }
  }
}

function portico(root, scene) {
  const lit = unlit('#fffdeb');
  box(root, white, 0, 3.21, 3.98, 7.76, .55, 3.8, .22);
  box(root, teal, 0, 3.25, 4.02, 7.83, .51, 3.86, .19);
  sign(root, 'MAIN ENTRANCE', '#ffffff', 0, 3.24, 5.962, 3.85, .38);
  const windowGlass = new MeshLambertMaterial({ color: glass, transparent: true, opacity: .26, depthWrite: false });
  const doors = [];
  for (const side of [-1, 1]) {
    cylinder(root, white, side * 3.35, 1.49, 5.43, .14, 3);
    cylinder(root, trim, side * 3.35, .17, 5.43, .16, .34);
    for (const dx of [1.43, 2.57]) cylinder(root, lit, side * dx, 2.93, 4.67, .12, .04);
    box(root, ink, side * 1.68, 1.47, 2.84, .11, 2.97, .15);
    box(root, windowGlass, side * 2.53, 1.45, 2.79, 1.63, 2.9, .04);
    box(root, teal, side * 2.53, 1.05, 2.82, 1.64, .12, .035);

    const door = group(scene, side * .825, 0, 2.94);
    doors.push(door);
    box(door, windowGlass, 0, 1.45, 0, 1.65, 2.9, .055);
    for (const dx of [-.795, .795]) box(door, ink, dx, 1.46, 0, .06, 2.92, .09);
    for (const y of [.055, 2.8]) box(door, ink, 0, y, 0, 1.65, .1, .095);
    box(door, teal, 0, 1.05, .035, 1.65, .12, .015);
    cross(door, teal, 0, 1.49, .04, .36, .024);
    batch(door);
  }
  box(root, ink, 0, 2.89, 2.93, 3.57, .12, .24);
  box(root, lit, 0, 2.91, 3.06, .32, .043, .025);
  return doors;
}

function tree(root, x, z, size, color, slim = false) {
  const tree = group(root, x, .19, z);
  tree.scale.setScalar(size);
  cylinder(tree, '#906b52', 0, .67, 0, .062, 1.36, .116, 10);
  shade(tree, 0, .034, 0, 1.55, 1.3, .38);
  if (slim) {
    oval(tree, color, 0, 1.96, 0, .57, 1.55, .57);
  } else {
    oval(tree, color, 0, 2, 0, .95, 1.15, .91);
    oval(tree, color, -.57, 1.77, .18, .62, .72, .63);
    oval(tree, color, .45, 1.82, .32, .64, .71, .68);
    rod(tree, '#926e50', [0, .52, 0], [.58, 1.42, .32], .055);
    rod(tree, '#926e50', [0, .69, 0], [-.5, 1.3, .22], .05);
  }
}

function ambulance(root) {
  const van = group(root, 5.87, 0, 6.83);
  const stripe = '#ed5a46';
  shade(van, 0, .007, 0, 6.8, 3.25, .6);
  box(van, ink, 0, .4, 0, 4.1, .32, 1.71, .15);
  box(van, white, .52, 1.27, 0, 3.18, 1.98, 1.89, .2);
  box(van, white, -1.38, .74, 0, 1.86, .86, 1.88, .17);
  box(van, white, -1.29, 1.39, 0, 1.35, 1.23, 1.84, .17);
  box(van, '#24506a', -1.54, 1.53, 0, .98, .75, 1.87, .075);
  box(van, white, -1.5, 1.97, 0, 1.16, .15, 1.91, .07);
  box(van, stripe, -1.52, 2.13, 0, .31, .18, 1.36, .07);
  box(van, white, -1.52, 2.14, 0, .32, .18, .48, .045);
  box(van, ink, -2.287, .68, 0, .1, .28, .77, .04);
  for (const side of [-1, 1]) {
    const z = side * .95;
    box(van, stripe, -.04, .88, z, 4.21, .19, .025);
    box(van, teal, .51, .711, z, 3.06, .058, .025);
    box(van, '#ffe198', -2.31, .85, side * .61, .05, .22, .38, .024);
    box(van, ink, -1.98, 1.33, side * 1.02, .15, .22, .21, .05);
    box(van, '#275c70', 1.37, 1.58, z, .95, .68, .04, .02);
    cross(van, stripe, -.12, 1.57, z, .76, .043);
    for (const x of [-1.48, 1.37]) {
      cylinder(van, '#213749', x, .39, z, .39, .24).rotation.x = Math.PI / 2;
      cylinder(van, trim, x, .39, z * 1.135, .225, .038).rotation.x = Math.PI / 2;
      cylinder(van, ink, x, .39, z * 1.16, .092, .038).rotation.x = Math.PI / 2;
    }
  }
}

function gardens(root) {
  box(root, '#b7dadd', 0, -.58, 0, 22.1, .73, 17.86, .36);
  box(root, '#eaf6f6', 0, -.3, 0, 22.25, .55, 18, .27);
  box(root, '#dae9e9', 0, -.063, 0, 21.86, .12, 17.54, .06);
  box(root, '#8daab4', 0, -.02, 6.97, 21.86, .04, 3.31);
  for (let i = -6; i <= 6; i++) {
    if (Math.abs(i) >= 2) box(root, white, i * 1.63, .002, 7.19, .86, .006, .078);
  }
  for (let i = 0; i < 7; i++) box(root, white, 0, .003, 5.66 + i * .44, 2.72, .006, .24);
  for (const [x, z, w, d] of [[-7.22, 3.29, 6.74, 2.91], [7.27, 4.54, 6.3, 1.13], [-9.84, -2.66, 1.46, 9.95], [9.73, -1.78, 1.69, 11.94], [0, -6.99, 20.82, 2.44]]) {
    box(root, white, x, .071, z, w, .19, d, .09);
    box(root, '#9cdb88', x, .173, z, w - .18, .09, d - .19, .044);
  }
  const greens = ['#55be84', '#82ce6f', '#34ad8a', '#a8d961'];
  const trees = [[-9.68, 2.67, 1.35], [-9.84, -2.79, 1.33], [-9.83, -5.38, 1.62], [-7.54, 2.5, .97],
    [-4.77, 3.11, .84], [4.76, 4.48, .63], [9.58, 3.9, .92], [9.78, 1.64, .92], [9.79, -.8, 1.19],
    [9.7, -3.63, 1.39], [9.14, -6.94, .98], [6.67, -6.91, 1.54], [3.3, -6.91, 1.43], [-8, -6.7, 1.2]];
  trees.forEach(([x, z, s], i) => tree(root, x, z, s, greens[i % 4], i % 3 === 1 || i === 3));
  for (let i = 0; i < 21; i++) {
    const right = i > 10;
    const radius = .28 + (i % 3) * .088;
    oval(root, greens[(i + 2) % 4], right ? 4.65 + (i - 11) * .54 : -9.83 + i * .51, .31, right ? 4.61 : 4.02, radius, radius, .38);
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
  shade(root, 0, .002, 2.27, 18.6, 6.24, .42);
  ambulance(root);
}

export function exterior(scene) {
  const outside = group(scene);
  gardens(outside);
  towers(outside);
  const doors = portico(outside, scene);
  batch(outside);
  return { outside, doors };
}
