import { CatmullRomCurve3, Mesh, MeshLambertMaterial, TubeGeometry, Vector3 } from 'three';
import { aqua, batch, box, cross, cylinder, group, ink, oval, rod, shade, sign, teal, unlit, white } from './model.js';

function curve(parent, color, radius, points) {
  const path = new CatmullRomCurve3(points.map(p => new Vector3(...p)));
  parent.add(new Mesh(new TubeGeometry(path, 16, radius, 8, false), new MeshLambertMaterial({ color })));
}

// Build the greeting around actual neck and elbow pivots so reversing the
// camera path also reverses the gesture.
function receptionist(lobby, scene) {
  const skin = '#efaa79', blush = '#ee896d', hair = '#372734', eye = '#261f2a';
  const coat = '#0da7a0';
  const body = group(lobby, 0, 0, -2.58);
  oval(body, coat, 0, 1.012, 0, .348, .368, .192);
  cylinder(body, skin, 0, 1.346, 0, .101, .212, .118);
  for (const s of [-1, 1]) {
    oval(body, coat, s * .287, 1.126, .008, .133, .204, .133).rotation.z = s * .4;
    box(body, white, s * .083, 1.252, .135, .061, .25, .037, .015).rotation.z = -s * .68;
  }
  box(body, white, -.17, 1.145, .171, .139, .064, .019, .009);
  sign(body, 'Maya', ink, -.17, 1.146, .183, .123, .041);
  cross(body, white, .203, 1.14, .159, .084, .022);
  oval(body, skin, -.333, .995, .165, .094, .085, .25);
  oval(body, skin, -.243, 1.012, .428, .131, .078, .128);

  const head = group(scene, 0, 1.393, -2.58);
  oval(head, hair, 0, .293, -.085, .366, .381, .321);
  oval(head, hair, .102, .538, -.282, .229, .214, .219);
  oval(head, skin, 0, .244, .026, .321, .337, .298);
  oval(head, skin, 0, .19, .32, .036, .028, .024);
  for (const s of [-1, 1]) {
    oval(head, skin, s * .314, .19, 0, .06, .084, .058);
    oval(head, '#ffdd90', s * .326, .134, .052, .021);
    oval(head, eye, s * .123, .235, .296, .032, .046, .019).rotation.y = s * .35;
    oval(head, white, s * .122 - .006, .252, .313, .009);
    oval(head, blush, s * .19, .158, .251, .051, .023, .011).rotation.y = s * .65;
    curve(head, hair, .011, [[s * .078, .325, .306], [s * .126, .346, .288], [s * .173, .335, .268]]);
    oval(head, hair, s * .31, .317, .052, .036, .14, .091).rotation.z = s * .16;
  }
  curve(head, '#993f44', .011, [[-.066, .119, .294], [0, .092, .29], [.066, .119, .294]]);
  oval(head, hair, -.13, .489, .149, .239, .119, .176).rotation.z = .5;
  oval(head, hair, .187, .47, .134, .211, .115, .153).rotation.z = -.61;
  batch(head);

  const arm = group(scene, .388, 1.081, -2.413);
  rod(body, skin, [.325, 1.117, .049], [.388, 1.081, .167], .083);
  oval(arm, skin, 0, .015, 0, .085, .089, .085);
  cylinder(arm, skin, 0, .163, 0, .055, .298, .082);
  oval(arm, skin, 0, .368, 0, .085, .102, .051);
  for (let i = 0; i < 4; i++) {
    oval(arm, skin, (i - 1.5) * .043, .449 - Math.abs(i - 1) * .013, 0, .023, .084, .023).rotation.z = (1.5 - i) * .13;
  }
  oval(arm, skin, -.088, .363, .008, .03, .076, .032).rotation.z = .71;
  cylinder(arm, ink, 0, .267, 0, .068, .045);
  oval(arm, white, 0, .266, .064, .036, .036, .014);
  batch(arm);
  return { head, arm };
}

function plant(parent, x, y, z, scale) {
  const g = group(parent, x, y, z);
  g.scale.setScalar(scale);
  shade(g, 0, .004, 0, .93, .72);
  cylinder(g, '#f5f6ec', 0, .229, 0, .252, .456, .182);
  cylinder(g, '#755749', 0, .455, 0, .235, .013);
  for (let i = 0; i < 9; i++) {
    const branch = group(g, 0, .43, 0);
    branch.rotation.y = i * 2.4;
    const height = .45 + i * .072;
    rod(branch, '#42885c', [0, 0, 0], [.24, height, 0], .012);
    oval(branch, ['#42986b', '#7aba61', '#2ba474'][i % 3], .245, height, 0, .106, .319, .045).rotation.z = -.9 + i * .063;
  }
}

function counter(lobby) {
  const wood = '#e2ad77';
  const desk = group(lobby, 0, 0, -1.919);
  shade(desk, 0, .006, .25, 5.8, 1.49);
  box(desk, ink, 0, .104, 0, 3.82, .2, .7, .082);
  box(desk, white, 0, .54, 0, 4.1, .817, .91, .146);
  box(desk, '#a87354', 0, .553, .449, 3.72, .728, .036);
  for (let i = -29; i <= 29; i++) box(desk, wood, i * .063, .549, .475, .047, .739, .033);
  box(desk, teal, 0, .58, .51, 1.58, .485, .084, .04);
  sign(desk, 'Reception', '#ffffff', .154, .58, .559, 1.06, .232);
  cross(desk, white, -.546, .58, .566, .231, .045);
  box(desk, unlit('#ffedb3'), 0, .923, 0, 4.065, .045, .964, .022);
  box(desk, white, 0, .97, 0, 4.23, .082, 1.068, .039);
  shade(desk, -.799, 1.014, -.15, .8, .46, .34);
  shade(desk, -.243, 1.014, -.23, .56, .38, .33);
  plant(desk, 1.51, 1.011, -.087, .303);
  box(desk, '#97b1bf', -.799, 1.026, -.15, .35, .032, .213, .014);
  box(desk, '#97b1bf', -.799, 1.126, -.171, .09, .216, .061);
  box(desk, ink, -.799, 1.362, -.177, .683, .436, .074, .034).rotation.x = -.11;
  cross(desk, aqua, -.8, 1.363, -.13, .087, .011);
  box(desk, teal, 1.075, 1.093, .288, .41, .163, .072, .012);
  sign(desk, 'Check-in', '#ffffff', 1.075, 1.091, .327, .344, .079);
}

export function lobby(scene) {
  const inside = group(scene);
  // Tiled floor, slatted wall, light coves and waiting-room seating.
  box(inside, '#e2eeee', 0, -.04, -1.29, 11, .08, 8.2);
  for (let i = -5; i <= 5; i++) {
    box(inside, '#c2d9dc', i, .001, -.99, .009, .002, 7.6);
    if (i > -4) box(inside, '#c2d9dc', 0, .001, -i - .5, 10, .002, .009);
  }
  box(inside, '#eef7f4', 0, 3.29, -1.25, 11, .32, 8.2);
  box(inside, '#daf3ef', 0, 1.607, -5.3, 11, 3.214, .12);
  box(inside, '#f0faf5', 0, 1.521, -5.16, 4.43, 3.065, .169, .079);
  box(inside, unlit('#ffefcc'), 0, 3.079, -5.157, 4.42, .066, .165);
  sign(inside, 'Mediora', '#106e71', .272, 2.602, -5.059, 1.711, .435);
  cross(inside, teal, -.904, 2.603, -5.001, .502, .123);
  for (const s of [-1, 1]) {
    box(inside, '#e3f5f2', s * 4.992, 1.55, -1.25, .091, 3.1, 8.2);
    for (let i = 0; i < 12; i++) box(inside, '#e8bc8b', s * (2.237 + i * .103), 1.58, -5.105, .075, 3.16, .186);
    plant(inside, s * 1.91, 0, -3.603, 1.21);
    cylinder(inside, ink, s * 1.36, 2.898, -2.51, .01, .55);
    cylinder(inside, teal, s * 1.36, 2.584, -2.51, .062, .175, .201);
    oval(inside, unlit('#fff2c7'), s * 1.36, 2.489, -2.51, .176, .051, .176);
    for (const z of [-3.9, -1.9, .1, 2.1]) {
      cylinder(inside, unlit('#fffefa'), s * .8, 3.126, z, .129, .026);
    }
    for (const z of [-.81, .05, .91]) {
      box(inside, teal, s * 2.995, .417, z, .731, .144, .795, .069);
      box(inside, '#64cbc2', s * 3.31, .784, z, .124, .735, .795, .057);
      for (const dx of [-.254, .254]) box(inside, ink, s * 2.995 + dx, .18, z, .044, .366, .58);
    }
    box(inside, white, s * 2.973, 1.61, 2.796, .787, 3.211, .086);
  }
  counter(inside);
  const staff = receptionist(inside, scene);
  batch(inside);
  return staff;
}
