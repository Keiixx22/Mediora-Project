import {
  BufferGeometry, CanvasTexture, Color, DoubleSide, Float32BufferAttribute, MeshBasicMaterial,
  MeshLambertMaterial, SRGBColorSpace, Sprite, SpriteMaterial, TextureLoader,
} from 'three';
import { batch, box, cross, cylinder, group, mesh, rod, shade, sign, surface, unlit } from './model.js';
import { bronze, metal, oak, pavement, randomSequence, stoneWall } from './finishes.js';

const graphite = '#223138', porcelain = '#f5f1e9';
const strip = unlit('#fff2ce');

// The camera is on the entrance axis before it reaches the desk. Use a fixed
// architectural cutout at human scale, behind the countertop, with no billboard
// rotation or synthetic facial movement.
async function receptionist(inside) {
  const map = await new TextureLoader().loadAsync(new URL('../images/mediora-host.webp', import.meta.url).href);
  map.colorSpace = SRGBColorSpace;
  const material = new MeshBasicMaterial({ map, transparent: true, alphaTest: .1 });
  surface(inside, material, 0, 1.342, -2.44, .769, .754);
}

// Arched, folded leaves grow out of the pot. Their lighter central ribs catch
// the indirect light from the entrance.
function plant(parent, x, z, scale) {
  const pot = group(parent, x, 0, z);
  pot.scale.setScalar(scale);
  shade(pot, 0, .007, 0, 1.1, .83, .55);
  cylinder(pot, '#dfdbcf', 0, .241, 0, .238, .47, .186, 40);
  cylinder(pot, bronze, 0, .476, 0, .24, .015, .24, 40);
  cylinder(pot, '#483429', 0, .486, 0, .218, .012);
  const vertices = [], colors = [], indices = [];
  const random = randomSequence(872 + Math.round(z * 50));
  for (let i = 0; i < 39; i++) {
    const theta = 2.4 * i;
    const spread = .15 + random() * .55;
    const length = .56 + random() * .93;
    const rise = length - spread * .5;
    const girth = .035 + .08 * random();
    const hue = new Color(['#568852', '#427963', '#619054', '#285f49'][i % 4]);
    const start = vertices.length / 3;
    for (let j = 0; j <= 18; j++) {
      const f = j / 18, r = .055 + spread * f ** 1.45;
      const width = girth * Math.sin(Math.PI * f) ** .82;
      for (const k of [-1, 0, 1]) {
        const dx = k * width;
        vertices.push(r * Math.cos(theta) - dx * Math.sin(theta),
          .46 + rise * Math.sin(f * 1.75) - f ** 5 * spread * .39 + Math.abs(dx) * .35,
          r * Math.sin(theta) + dx * Math.cos(theta));
        hue.clone().multiplyScalar((.29 + f * .86) * (k === 0 ? 1.32 : 1)).toArray(colors, colors.length);
      }
      if (j === 0) continue;
      const a = start + (j - 1) * 3;
      for (const n of [a, a + 1]) indices.push(n, n + 1, n + 3, n + 3, n + 1, n + 4);
    }
  }
  const leaves = new BufferGeometry();
  leaves.setAttribute('position', new Float32BufferAttribute(vertices, 3));
  leaves.setAttribute('color', new Float32BufferAttribute(colors, 3));
  leaves.setIndex(indices);
  leaves.computeVertexNormals();
  return mesh(pot, leaves, new MeshLambertMaterial({ vertexColors: true, side: DoubleSide }), 0, 0, 0);
}

// Floating speech bubble beside the receptionist. It pops in when the camera
// reaches reception, shows typing dots, then alternates between two greetings.
function chatBubble(parent) {
  const canvas = document.createElement('canvas');
  canvas.width = 512;
  canvas.height = 256;
  const ctx = canvas.getContext('2d');
  const map = new CanvasTexture(canvas);
  map.colorSpace = SRGBColorSpace;
  map.anisotropy = 4;
  const material = new SpriteMaterial({ map, transparent: true, depthWrite: false });
  const sprite = new Sprite(material);
  sprite.position.set(.36, 1.79, -2.3);
  sprite.scale.set(.46, .23, 1);
  sprite.visible = false;
  parent.add(sprite);

  const messages = ['Welcome to Mediora!', "We're here to help."];
  let lastKey = '';

  function roundedRect(x, y, w, h, r) {
    ctx.beginPath();
    ctx.moveTo(x + r, y);
    ctx.arcTo(x + w, y, x + w, y + h, r);
    ctx.arcTo(x + w, y + h, x, y + h, r);
    ctx.arcTo(x, y + h, x, y, r);
    ctx.arcTo(x, y, x + w, y, r);
    ctx.closePath();
  }

  function draw(key, message, time) {
    if (key === lastKey) return;
    lastKey = key;
    ctx.clearRect(0, 0, 512, 256);
    // Bubble body with a soft drop shadow.
    ctx.save();
    ctx.shadowColor = 'rgba(18, 59, 74, .2)';
    ctx.shadowBlur = 18;
    ctx.shadowOffsetY = 8;
    ctx.fillStyle = 'rgba(255, 255, 255, .96)';
    roundedRect(18, 16, 476, 176, 44);
    ctx.fill();
    ctx.restore();
    // Tail pointing down-left toward the receptionist.
    ctx.fillStyle = 'rgba(255, 255, 255, .96)';
    ctx.beginPath();
    ctx.moveTo(100, 186);
    ctx.lineTo(58, 238);
    ctx.lineTo(162, 190);
    ctx.closePath();
    ctx.fill();
    // Teal outline.
    ctx.strokeStyle = '#9fd8d4';
    ctx.lineWidth = 5;
    roundedRect(18, 16, 476, 176, 44);
    ctx.stroke();
    ctx.beginPath();
    ctx.moveTo(100, 188);
    ctx.lineTo(58, 238);
    ctx.lineTo(162, 191);
    ctx.stroke();

    if (message) {
      ctx.fillStyle = '#123b4a';
      let size = 46;
      ctx.font = `700 ${size}px Manrope, Arial, sans-serif`;
      while (ctx.measureText(message).width > 420 && size > 24) {
        size -= 2;
        ctx.font = `700 ${size}px Manrope, Arial, sans-serif`;
      }
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';
      ctx.fillText(message, 256, 104);
    } else {
      for (let i = 0; i < 3; i++) {
        const bounce = Math.max(0, Math.sin(time * 7 - i * .9));
        ctx.fillStyle = `rgba(0, 132, 127, ${.35 + .65 * bounce})`;
        ctx.beginPath();
        ctx.arc(212 + i * 44, 104 - bounce * 12, 12, 0, Math.PI * 2);
        ctx.fill();
      }
    }
    map.needsUpdate = true;
  }

  let enteredAt = -1;
  return (time, progress, inside) => {
    const visible = inside > .05;
    sprite.visible = visible;
    if (!visible) {
      enteredAt = -1;
      return;
    }
    if (enteredAt < 0) enteredAt = time;
    const age = time - enteredAt;
    // Pop-in with a gentle overshoot.
    const p = Math.min(1, age / .55);
    const c1 = 1.70158, c3 = c1 + 1;
    const pop = 1 + c3 * (p - 1) ** 3 + c1 * (p - 1) ** 2;
    // Cycle: typing -> greeting 1 -> typing -> greeting 2.
    const cycle = age % 7.4;
    let message = null, key;
    if (cycle < .7) {
      key = 'typing0-' + Math.floor(time * 12);
    } else if (cycle < 3.6) {
      key = 'm0';
      message = messages[0];
    } else if (cycle < 4.3) {
      key = 'typing1-' + Math.floor(time * 12);
    } else {
      key = 'm1';
      message = messages[1];
    }
    draw(key, message, time);
    sprite.position.y = 1.79 + Math.sin(time * 1.5) * .012;
    sprite.scale.set(.46 * pop, .23 * pop, 1);
    material.opacity = Math.min(1, inside) * Math.min(1, age / .3);
  };
}

function workstation(desk) {
  const screen = group(desk, -.51, 1.01, -.123);
  shade(screen, 0, .004, 0, .48, .38, .57);
  box(screen, metal, 0, .012, 0, .22, .019, .166, .007);
  box(screen, metal, 0, .143, .009, .063, .252, .028, .008);
  const monitor = group(screen, 0, .251, 0);
  monitor.rotation.x = -.111;
  box(monitor, graphite, 0, 0, 0, .551, .329, .038, .015);
  box(monitor, '#35464e', 0, -.018, .016, .382, .21, .041, .019);
  for (let i = 0; i < 15; i++) {
    box(monitor, '#172023', .084 + i * .006, -.086, .037, .003, .018, .003);
  }
  box(monitor, metal, 0, -.09, .042, .064, .158, .02, .008);
  cross(monitor, '#acdacf', 0, .038, .042, .036, .005);

  // Brushed metal counter sign, tilted slightly toward incoming patients.
  const plate = group(desk, .338, 1.071, -.104);
  plate.rotation.x = -.15;
  box(plate, bronze, 0, 0, 0, .287, .115, .019, .006);
  box(plate, '#183b3e', 0, 0, .01, .277, .105, .006, .002);
  sign(plate, 'Reception', '#fff4db', 0, .001, .014, .24, .048, 600);
  box(desk, bronze, .338, 1.015, -.104, .305, .015, .08, .006);
  shade(desk, .338, 1.012, -.104, .58, .238, .55);
}

function counter(inside, wood) {
  const desk = group(inside, 0, 0, -1.982);
  shade(desk, 0, .008, .23, 6.33, 1.6, .71);
  box(desk, graphite, 0, .07, 0, 3.88, .13, .654, .028);
  box(desk, strip, 0, .127, 0, 3.98, .015, .72);
  box(desk, '#d0c1ac', 0, .542, 0, 4.07, .812, .784, .07);
  for (const side of [-1, 1]) {
    surface(desk, wood, side * .975, .535, .394, 1.951, .797);
    box(desk, bronze, side * 1.945, .542, .393, .014, .80, .018);
  }
  box(desk, '#163938', 0, .55, .421, 1.62, .72, .04, .016);
  box(desk, bronze, 0, .55, .444, 1.54, .65, .009);
  box(desk, '#193c3d', 0, .55, .452, 1.525, .635, .01);
  sign(desk, 'R E C E P T I O N', '#fff9e6', 0, .493, .462, 1.13, .12, 600);
  cross(desk, bronze, 0, .679, .471, .147, .024);
  box(desk, strip, 0, .939, 0, 4.124, .016, .84);
  box(desk, porcelain, 0, .977, 0, 4.169, .066, .87, .014);
  box(desk, bronze, 0, .962, .436, 4.126, .004, .002);
  shade(desk, 0, 1.012, -.372, .97, .26, .42);
  workstation(desk);
}

function backdrop(inside, wood) {
  const plants = [];
  box(inside, '#a9a89f', 0, 1.56, -5.28, 11, 3.12, .14);
  surface(inside, stoneWall(), 0, 1.56, -4.94, 3.61, 3.12);
  for (const s of [-1, 1]) {
    surface(inside, wood, s * 2.73, 1.56, -5.07, 1.86, 3.12);
    box(inside, bronze, s * 1.815, 1.56, -4.949, .024, 3.12, .195);
    box(inside, strip, s * 1.84, 1.56, -4.978, .022, 3.12, .018);
    box(inside, graphite, s * 3.71, 1.56, -5.043, .1, 3.12, .166);
    plants.push(plant(inside, s * 1.29, -3.656, 1.114));
  }
  // Standoff letters with a soft shadow on the limestone behind them.
  sign(inside, 'Mediora', '#877b685c', .206, 2.284, -4.923, 1.333, .328, 750);
  sign(inside, 'Mediora', '#174849', .196, 2.299, -4.889, 1.333, .328, 750);
  cross(inside, '#0b817d', -.658, 2.305, -4.89, .307, .064);
  return plants;
}

export async function lobby(scene) {
  const inside = group(scene);
  const host = receptionist(inside);
  const wood = oak();
  surface(inside, pavement(true), 0, .001, -1.26, 10.05, 8.31).rotation.x = -Math.PI / 2;
  for (let i = -5; i <= 5; i++) {
    box(inside, '#acafaa', i, .002, -.99, .004, .002, 7.71);
    if (i > -4) box(inside, '#acafaa', 0, .002, -i - .5, 10, .002, .004);
  }
  box(inside, '#f3f0e8', 0, 3.24, -1.25, 11, .21, 8.2);
  const plants = backdrop(inside, wood);
  for (const s of [-1, 1]) {
    box(inside, '#edece5', s * 4.992, 1.55, -1.25, .091, 3.1, 8.2);
    box(inside, strip, s * 1.904, 3.104, -1.09, .067, .032, 7.64);
    box(inside, bronze, s * 1.954, 3.104, -1.09, .017, .038, 7.64);
    // Slim bronze pendant with opal diffuser.
    for (const dx of [-.252, .252]) {
      cylinder(inside, graphite, s * .93 + dx, 2.735, -2.751, .004, .82);
    }
    box(inside, bronze, s * .93, 2.316, -2.751, .733, .071, .066, .011);
    box(inside, strip, s * .93, 2.277, -2.751, .707, .017, .065, .007);
    for (const z of [-3.9, -1.9, .1, 2.1]) {
      cylinder(inside, bronze, s * .69, 3.126, z, .098, .027);
      cylinder(inside, strip, s * .69, 3.111, z, .079, .012);
    }
    for (const z of [-.81, -.05, .71]) {
      const seat = group(inside, s * 2.903, 0, z);
      shade(seat, 0, .006, 0, 1.12, 1.23);
      box(seat, '#465a59', 0, .346, 0, .685, .07, .737, .017);
      box(seat, '#617e77', 0, .433, 0, .657, .127, .707, .054);
      box(seat, '#54756f', s * .309, .686, 0, .114, .567, .715, .049).rotation.z = -s * .103;
      for (const dx of [-.24, .24]) for (const dz of [-.267, .267]) {
        rod(seat, metal, [dx, .331, dz], [dx * 1.13, 0, dz], .019);
      }
    }
    box(inside, porcelain, s * 2.973, 1.61, 2.796, .787, 3.211, .086);
  }
  counter(inside, wood);
  const bubble = chatBubble(inside);
  await host;
  batch(inside);
  return {
    update(time, progress, insideAmount) {
      for (let i = 0; i < plants.length; i++) {
        const leaves = plants[i];
        leaves.rotation.z = Math.sin(time * .8 + i * 1.9) * .022;
        leaves.rotation.x = Math.cos(time * .62 + i * 1.3) * .018;
      }
      bubble(time, progress, insideAmount);
    },
  };
}
