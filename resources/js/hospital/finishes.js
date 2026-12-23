import { MeshBasicMaterial, MeshPhongMaterial, MirroredRepeatWrapping, ShaderMaterial, SRGBColorSpace, TextureLoader } from 'three';
import { texture } from './model.js';

// Seed the grain and foliage so the stills and the live scene have the same details.
export function randomSequence(seed) {
  return () => {
    seed = Math.imul(seed, 1664525) + 1013904223 >>> 0;
    return seed / 4294967296;
  };
}

function gradient(ctx, x, y, w, h, stops, horizontal = false) {
  const ramp = ctx.createLinearGradient(x, y, horizontal ? x + w : x, horizontal ? y : y + h);
  for (const [at, color] of stops) ramp.addColorStop(at, color);
  ctx.fillStyle = ramp;
  ctx.fillRect(x, y, w, h);
}

function pool(ctx, x, y, w, h, color) {
  ctx.save();
  ctx.translate(x, y);
  ctx.scale(w, h);
  const glow = ctx.createRadialGradient(0, 0, 0, 0, 0, 1);
  glow.addColorStop(0, color);
  glow.addColorStop(1, color.slice(0, 7) + '00');
  ctx.fillStyle = glow;
  ctx.fillRect(-1, -1, 2, 2);
  ctx.restore();
}

// Layer low-frequency mineral variation with short, fine grain.
function grain(ctx, seed, strength) {
  const random = randomSequence(seed);
  const { width, height } = ctx.canvas;
  const tile = document.createElement('canvas');
  const small = tile.getContext('2d');
  ctx.save();
  ctx.globalCompositeOperation = 'soft-light';
  for (let n = 16; n <= 512; n *= 2) {
    tile.width = tile.height = n;
    const pixels = small.createImageData(n, n);
    for (let i = 0; i < pixels.data.length; i += 4) {
      const value = random() * 255;
      pixels.data[i] = pixels.data[i + 1] = pixels.data[i + 2] = value;
      pixels.data[i + 3] = 255;
    }
    small.putImageData(pixels, 0, 0);
    ctx.globalAlpha = strength;
    ctx.drawImage(tile, 0, 0, width, height);
  }
  ctx.restore();
}

export function stoneWall() {
  const map = texture(1024, 768, ctx => {
    const random = randomSequence(19);
    gradient(ctx, 0, 0, 1024, 768, [[0, '#fff5da'], [.16, '#e9e4d9'], [.6, '#c5c2bc'], [1, '#858789']]);
    for (let i = 0; i < 17; i++) {
      let x = random() * 1800 - 840;
      ctx.beginPath();
      ctx.moveTo(x, 0);
      for (let y = 0; y < 780; y += 3) {
        x += 3.7 + (random() - .5) * 13 + Math.sin(y * .04 + i) * 3.2;
        ctx.lineTo(x, y);
      }
      ctx.lineWidth = .6 + random() * 1.6;
      ctx.strokeStyle = '#81746233';
      ctx.shadowColor = '#78665365';
      ctx.shadowBlur = 11;
      ctx.stroke();
    }
    ctx.shadowBlur = 0;
    grain(ctx, 72, .095);
    for (const x of [195, 829]) {
      ctx.fillStyle = '#4f504c60';
      ctx.fillRect(x, 0, 1.5, 768);
      ctx.fillStyle = '#ffffff88';
      ctx.fillRect(x + 1.5, 0, 1, 768);
    }
    for (const x of [0, 1024]) pool(ctx, x, 270, 90, 900, '#ffecc496');
    for (const x of [300, 724]) pool(ctx, x, 85, 167, 393, '#fff9e3c5');
    pool(ctx, 512, 175, 326, 211, '#fffdf6bb');
  });
  return new MeshBasicMaterial({ map });
}

export function oak() {
  const map = texture(512, 512, ctx => {
    const random = randomSequence(850);
    gradient(ctx, 0, 0, 512, 512, [[0, '#654232'], [.1, '#c49669'], [.6, '#aa784f'], [1, '#745037']]);
    for (let i = 0; i < 1800; i++) {
      ctx.fillStyle = random() < .48 ? '#402b1919' : '#ffdeb41a';
      ctx.fillRect(random() * 512, random() * 740 - 290, random() * 2, random() * 459);
    }
    for (let x = 0; x < 512; x += 16) {
      gradient(ctx, x, 0, 16, 512, [[0, '#ffdcab70'], [.5, '#d3893900'], [.73, '#5a44292e'], [.77, '#25150ada'], [1, '#583d29']], true);
    }
    grain(ctx, 8, .051);
  });
  return new MeshBasicMaterial({ map });
}

export function pavement(indoor) {
  const map = texture(768, 512, ctx => {
    if (indoor) {
      gradient(ctx, 0, 0, 768, 512, [[0, '#eef5f3'], [.5, '#d6d6cf'], [.8, '#aca59a'], [1, '#e5dbca']]);
      for (const x of [244, 524]) pool(ctx, x, 302, 26, 117, '#fff6d9a4');
      pool(ctx, 384, 382, 223, 63, '#7250306a');
    } else {
      ctx.fillStyle = '#69747a';
      ctx.fillRect(0, 0, 768, 512);
    }
    grain(ctx, 159, indoor ? .061 : .18);
  });
  return new MeshBasicMaterial({ map });
}

export const bronze = new MeshPhongMaterial({ color: '#b49663', specular: '#fff4d6', shininess: 38 });
export const metal = new MeshPhongMaterial({ color: '#8899a2', specular: '#eefaff', shininess: 33 });

/** Reflection atlas for the front, side and entry glass. The view vector
 * moves the reflection as the camera comes down to street level. */
export async function glazing() {
  const map = await new TextureLoader().loadAsync(new URL('../images/hospital-entrance.webp', import.meta.url).href);
  map.colorSpace = SRGBColorSpace;
  map.wrapS = MirroredRepeatWrapping;
  function glass(clear) {
    return new ShaderMaterial({
      transparent: clear, depthWrite: !clear,
      uniforms: { environment: { value: map }, clearPane: { value: clear } },
      vertexShader: `
        varying vec3 world;
        varying vec3 face;
        varying vec2 pane;
        void main() {
          pane = uv;
          face = normalize(mat3(modelMatrix) * normal);
          world = (modelMatrix * vec4(position, 1.)).xyz;
          gl_Position = projectionMatrix * viewMatrix * vec4(world, 1.);
        }`,
      fragmentShader: `
        uniform sampler2D environment;
        uniform bool clearPane;
        varying vec3 world;
        varying vec3 face;
        varying vec2 pane;
        void main() {
          vec3 eye = normalize(world - cameraPosition);
          vec3 ray = reflect(eye, face);
          float fresnel = pow(1. - abs(dot(face, eye)), 3.);
          float along = dot(world, vec3(face.z, 0., -face.x));
          vec2 uv = vec2(.48 + .053 * along + .31 * ray.x, .68 + .047 * (world.y - 5.) + .64 * ray.y);
          vec3 sky = texture2D(environment, uv, 1.4).rgb;
          vec3 tint = mix(vec3(.018,.087,.115), vec3(.12,.32,.41), pane.y);
          vec3 reflection = sky * vec3(.56,.78,.92);
          vec3 facade = tint * (.66 + .3 * face.z) + reflection * (.29 + .39 * fresnel);
          // Occlusion from the projecting slab and a thin reflected strip at the sill.
          facade *= 1. - .52 * smoothstep(.78, 1., pane.y);
          facade += vec3(.17,.24,.25) * (1. - smoothstep(0.,.028,pane.y));
          gl_FragColor = clearPane
            ? vec4(reflection + vec3(.03,.17,.21), .19 + .28 * sky.g + .2 * fresnel)
            : vec4(facade, 1.);
          #include <colorspace_fragment>
        }`,
    });
  }
  return { curtain: glass(false), door: glass(true) };
}
