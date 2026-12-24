import {
  Color, DirectionalLight, HemisphereLight, MathUtils, PCFSoftShadowMap,
  PerspectiveCamera, Scene, WebGLRenderer,
} from 'three';
import { exterior } from './exterior.js';
import { lobby } from './lobby.js';
import { glazing } from './finishes.js';

const { lerp, smoothstep } = MathUtils;

export async function hospital(canvas, context) {
  const renderer = new WebGLRenderer({ canvas, context, alpha: true, antialias: true });
  renderer.shadowMap.enabled = true;
  renderer.shadowMap.type = PCFSoftShadowMap;
  // Only the architecture casts sunlight. Both it and the sun are stationary.
  renderer.shadowMap.autoUpdate = false;
  renderer.shadowMap.needsUpdate = true;
  const scene = new Scene();
  const camera = new PerspectiveCamera(30, 1, .045, 105);
  const sky = new HemisphereLight(0xe0f4ff, 0xa9c4d9, 1.84);
  const sun = new DirectionalLight(0xfff2da, 2.54);
  sun.position.set(-16, 27, 13);
  sun.castShadow = true;
  Object.assign(sun.shadow.camera, { left: -15, right: 15, top: 17, bottom: -11, near: .5, far: 60 });
  sun.shadow.mapSize.setScalar(2048);
  sun.shadow.normalBias = .024;
  sun.shadow.bias = -.00016;
  const bounce = new DirectionalLight(0xc6ecff, .73);
  bounce.position.set(9, 6, -3);
  const lamp = new DirectionalLight(0xffebda, 0);
  lamp.position.set(2, 3, 6);
  scene.add(sky, sun, bounce, lamp);

  const [glass, interior] = await Promise.all([glazing(), lobby(scene)]);
  const { doors, outside, animate } = exterior(scene, glass);
  const animators = [animate, interior?.update].filter(Boolean);
  doors.forEach(door => door.traverse(m => { m.castShadow = false; }));

  let height, mobile, offsetX, offsetY;
  function resize(width, h, portrait) {
    const aspect = camera.aspect = width / h;
    mobile = portrait;
    height = Math.max(mobile ? (h < 680 ? 68 : 57) : 19.8 / .76, 28.7 / (aspect * (mobile ? .98 : .55)));
    offsetX = mobile ? .025 : .415;
    offsetY = mobile ? (h < 680 ? -.39 : -.33) : .041;
    renderer.setPixelRatio(Math.min(devicePixelRatio, 2, Math.sqrt(2450000 / (width * h))));
    renderer.setSize(width, h, false);
  }

  const outdoor = new Color('#e0f4ff'), indoor = new Color('#fff6ea');
  function render(progress, time = 0) {
    // Arc from a high three-quarter view onto the centre line of the entrance.
    // Slow down near the doors and leave time to read the reception options.
    const t = Math.min(1, progress / .9);
    const approach = smoothstep(t, 0, .61);
    const aim = smoothstep(t, 0, .52);
    const walk = smoothstep(t, .5, 1);
    const inside = smoothstep(t, .62, .86);
    const arrive = smoothstep(t, .73, 1);
    const startFov = MathUtils.radToDeg(2 * Math.atan(height / 108));
    camera.fov = lerp(lerp(startFov, mobile ? 65 : 43, aim), mobile ? Math.max(56, MathUtils.radToDeg(2 * Math.atan(.249 / camera.aspect))) : 38, walk);
    const z = -.09 + 43.54 * (1 - t) ** 2 * (1 + .58 * t);
    // Gentle idle drift outdoors only; once inside reception the camera stays still
    // so the potted plants are the only moving elements there.
    const drift = 1 - inside;
    const driftX = Math.sin(time * .43 + .6) * .05 * drift;
    const driftY = Math.sin(time * .58) * .055 * drift;
    camera.position.set(22.9 * (1 - approach) ** 2 + driftX, 1.51 + 25.4 * (1 - approach) ** 2 - .034 * arrive + driftY, z);
    camera.lookAt(0, lerp(4.55, 1.46, aim) - .093 * arrive + Math.cos(time * .47) * .03 * drift, -2.54 * walk);
    camera.updateProjectionMatrix();
    // Off-axis projection keeps straight lines straight as copy moves out.
    camera.projectionMatrix.elements[8] = -(offsetX * (1 - aim) + (mobile ? 0 : .39) * arrive);
    camera.projectionMatrix.elements[9] = -(offsetY * (1 - aim) + (mobile ? .246 : 0) * arrive);
    camera.projectionMatrixInverse.copy(camera.projectionMatrix).invert();

    const open = smoothstep(z, 4.2, 10.5);
    doors.forEach((d, i) => {
      d.position.x = (i ? 1 : -1) * (.825 + 1.625 * (1 - open));
      d.visible = z > 2.84;
    });
    outside.visible = z > 2.53 || renderer.shadowMap.needsUpdate;
    sky.color.lerpColors(outdoor, indoor, inside);
    lamp.intensity = lerp(.18, 1.76, inside);
    for (const update of animators) update(time, progress, inside);
    renderer.render(scene, camera);
  }
  return { resize, render };
}
