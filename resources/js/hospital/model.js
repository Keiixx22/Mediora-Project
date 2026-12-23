import {
  BoxGeometry, CanvasTexture, CylinderGeometry, Group, Mesh, MeshBasicMaterial,
  MeshLambertMaterial, PlaneGeometry, SphereGeometry, SRGBColorSpace, Vector3,
} from 'three';
import { RoundedBoxGeometry } from 'three/addons/geometries/RoundedBoxGeometry.js';
import { mergeGeometries } from 'three/addons/utils/BufferGeometryUtils.js';

// The entrance faces +Z. All dimensions, including the camera path, are in metres.
export const white = '#fafdfc', teal = '#009e98', ink = '#183e50', aqua = '#52d9ca';
const solids = new Map();
const cube = new BoxGeometry();
const sphere = new SphereGeometry(1, 20, 14);
const foliage = new SphereGeometry(1, 14, 10);
const plane = new PlaneGeometry();

export function group(parent, x = 0, y = 0, z = 0) {
  const g = new Group();
  g.position.set(x, y, z);
  parent.add(g);
  return g;
}

export function unlit(color) {
  return new MeshBasicMaterial({ color });
}

export function mesh(parent, geometry, finish, x, y, z) {
  if (typeof finish === 'string') {
    if (!solids.has(finish)) solids.set(finish, new MeshLambertMaterial({ color: finish }));
    finish = solids.get(finish);
  }
  const m = new Mesh(geometry, finish);
  m.position.set(x, y, z);
  m.castShadow = m.receiveShadow = !finish.transparent && !finish.isMeshBasicMaterial;
  parent.add(m);
  return m;
}

export function box(parent, color, x, y, z, w, h, d, bevel = 0) {
  if (bevel) return mesh(parent, new RoundedBoxGeometry(w, h, d, 2, bevel), color, x, y, z);
  const m = mesh(parent, cube, color, x, y, z);
  m.scale.set(w, h, d);
  return m;
}

export function oval(parent, color, x, y, z, rx, ry = rx, rz = rx) {
  const m = mesh(parent, ry > .45 ? foliage : sphere, color, x, y, z);
  m.scale.set(rx, ry, rz);
  return m;
}

export function cylinder(parent, color, x, y, z, r, h, bottom = r, sides = 24) {
  return mesh(parent, new CylinderGeometry(r, bottom, h, sides), color, x, y, z);
}

export function rod(parent, color, start, end, radius) {
  const from = new Vector3(...start), to = new Vector3(...end);
  const center = from.clone().lerp(to, .5);
  const m = cylinder(parent, color, center.x, center.y, center.z, radius, from.distanceTo(to), radius, 10);
  m.quaternion.setFromUnitVectors(new Vector3(0, 1, 0), to.sub(from).normalize());
  return m;
}

export function cross(parent, color, x, y, z, size, depth = .12) {
  const g = group(parent, x, y, z);
  box(g, color, 0, 0, 0, size / 3, size, depth, size * .04);
  box(g, color, 0, 0, .002, size, size / 3, depth, size * .04);
  return g;
}

export function texture(w, h, draw) {
  const canvas = document.createElement('canvas');
  canvas.width = w;
  canvas.height = h;
  draw(canvas.getContext('2d'));
  const map = new CanvasTexture(canvas);
  map.colorSpace = SRGBColorSpace;
  map.anisotropy = 4;
  return map;
}

export function surface(parent, material, x, y, z, w, h) {
  const m = mesh(parent, plane, material, x, y, z);
  m.scale.set(w, h, 1);
  return m;
}

export function sign(parent, text, color, x, y, z, w, h, weight = 800) {
  const width = Math.round(128 * w / h);
  const map = texture(width, 128, ctx => {
    ctx.font = weight + ' 116px Manrope, Arial, sans-serif';
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillStyle = color;
    ctx.fillText(text, width / 2, 61, width);
  });
  return surface(parent, new MeshBasicMaterial({ map, transparent: true, depthWrite: false }), x, y, z, w, h);
}

// Soft contact shading complements the single cached directional shadow map.
const shadeMap = texture(128, 128, ctx => {
  const gradient = ctx.createRadialGradient(64, 64, 0, 64, 64, 64);
  gradient.addColorStop(0, '#fff');
  gradient.addColorStop(.5, '#ffffff77');
  gradient.addColorStop(1, '#ffffff00');
  ctx.fillStyle = gradient;
  ctx.fillRect(0, 0, 128, 128);
});
export function shade(parent, x, y, z, w, d, opacity = .32) {
  const m = mesh(parent, plane, new MeshBasicMaterial({
    map: shadeMap, transparent: true, depthWrite: false, color: '#114459', opacity,
  }), x, y, z);
  m.scale.set(w, d, 1);
  m.rotation.x = -Math.PI / 2;
}

// Batch stationary coloured surfaces into one draw call per zone. Keep moving
// parts, transparent glass, signs and contact shadows separate.
export function batch(zone) {
  zone.updateWorldMatrix(true, true);
  const local = zone.matrixWorld.clone().invert();
  const pieces = [];
  const originals = [];
  zone.traverse(node => {
    if (!node.isMesh || !node.material.isMeshLambertMaterial || node.material.transparent || node.material.vertexColors) return;
    const g = node.geometry.clone();
    const positions = g.getAttribute('position');
    const colors = positions.clone();
    const c = node.material.color;
    // Fade glass toward the sill and foliage toward the ground.
    const base = node.userData.baseLight ?? (node.geometry === foliage ? .4 : 1);
    for (let i = 0; i < colors.count; i++) {
      const u = node.geometry === foliage ? (positions.getY(i) + 1) / 2 : positions.getY(i) + .5;
      const light = base + (1 - base) * u;
      colors.setXYZ(i, c.r * light, c.g * light, c.b * Math.sqrt(light));
    }
    if (!g.index) g.setIndex(Array.from({ length: positions.count }, (_, i) => i));
    g.applyMatrix4(local.clone().multiply(node.matrixWorld));
    g.setAttribute('color', colors);
    pieces.push(g);
    originals.push(node);
  });
  if (!pieces.length) return;
  originals.forEach(m => m.removeFromParent());
  mesh(zone, mergeGeometries(pieces), new MeshLambertMaterial({ vertexColors: true }), 0, 0, 0);
}
