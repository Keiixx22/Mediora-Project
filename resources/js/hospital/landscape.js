import {
  BufferGeometry, Color, DoubleSide, Float32BufferAttribute, MeshLambertMaterial, Vector3,
} from 'three';
import { cylinder, group, mesh, rod, shade } from './model.js';
import { randomSequence } from './finishes.js';

// Reuse a few branch crowns at different scales and angles. Each cluster has
// a shaded centre and small sprays of leaves breaking up its silhouette.
function crown(seed, count) {
  const random = randomSequence(seed);
  const points = [], colors = [], normals = [];
  const up = new Vector3(0, 1, 0);
  const tint = new Color();
  function triangle(center, radius, light, angle) {
    const normal = center.clone().normalize();
    const tangent = new Vector3().crossVectors(normal, up).normalize();
    const across = new Vector3().crossVectors(normal, tangent);
    const offset = radius * (.5 + random() * .43);
    tint.setRGB(light * .94, light, light * (.77 + .4 * random()));
    for (let n = 0; n < 3; n++) {
      const a = angle + n * Math.PI * 2 / 3;
      const vertex = center.clone().addScaledVector(tangent, radius * Math.cos(a))
        .addScaledVector(across, offset * Math.sin(a));
      if (!n) vertex.addScaledVector(normal, radius * .54);
      vertex.toArray(points, points.length);
      normal.toArray(normals, normals.length);
      tint.toArray(colors, colors.length);
    }
  }
  for (let k = 0; k < count; k++) {
    const heading = 2.4 * k;
    const y = 2 * (k + .5) / count - 1, r = Math.sqrt(1 - y * y);
    const base = new Vector3(r * Math.cos(heading), y, r * Math.sin(heading)).multiplyScalar(.67 + random() * .212);
    const light = .57 + y * .22 + random() * .27;
    triangle(base, .46, light * .47, heading);
    for (let j = 0; j < 15; j++) {
      const p = base.clone().add(new Vector3(random() - .5, random() - .5, random() - .5).multiplyScalar(.44));
      triangle(p, .077 + random() * .156, light * (.55 + random() * .73), random() * 6);
    }
  }
  const geometry = new BufferGeometry();
  geometry.setAttribute('position', new Float32BufferAttribute(points, 3));
  geometry.setAttribute('color', new Float32BufferAttribute(colors, 3));
  geometry.setAttribute('normal', new Float32BufferAttribute(normals, 3));
  return geometry;
}

const canopy = crown(275, 136);
const hedge = crown(512, 43);
const greens = ['#679752', '#8ba84d', '#468470', '#70995e'].map(color =>
  new MeshLambertMaterial({ vertexColors: true, color, side: DoubleSide }));

export function shrub(parent, x, y, z, size, variant) {
  const leaves = mesh(parent, hedge, greens[variant % 4], x, y, z);
  leaves.scale.set(size * 1.22, size * .93, size);
  leaves.rotation.y = x * 3;
  return leaves;
}

export function trees(root) {
  const layout = [[-9.68, 2.67, 1.38], [-9.84, -2.79, 1.33], [-9.83, -5.38, 1.62], [-7.54, 2.5, .97],
    [-4.77, 3.11, .86], [4.82, 4.39, .68], [9.58, 3.9, 1.12], [9.78, 1.64, .92], [9.79, -.8, 1.19],
    [9.7, -3.63, 1.39], [9.14, -6.94, .98], [6.67, -6.91, 1.54], [3.3, -7.33, 1.06], [-8, -6.7, 1.2]];
  const sway = [];
  layout.forEach(([x, z, size], i) => {
    const tree = group(root, x, .19, z);
    tree.scale.setScalar(size);
    tree.rotation.y = i * 1.68;
    const slim = i % 3 === 1 || i === 3;
    const width = slim ? .58 : 1.25;
    cylinder(tree, '#755842', 0, .97, 0, .026, 1.94, .092, 8);
    shade(tree, 0, .034, 0, 1.87, 1.75, .5);
    for (let j = 0; j < 7; j++) {
      const dx = width * .49 * Math.cos(j * 2.4), dz = width * .49 * Math.sin(j * 2.4);
      rod(tree, '#755842', [0, .6 + j * .132, 0], [dx, 1.58 + j * .14, dz], .036);
    }
    const leaves = mesh(tree, canopy, greens[i % 4], 0, 2.38, 0);
    leaves.scale.set(width, slim ? 1.75 : 1.31, width * .86);
    sway.push({ node: leaves, phase: i * 1.31, amount: slim ? .05 : .032 });
  });
  return sway;
}
