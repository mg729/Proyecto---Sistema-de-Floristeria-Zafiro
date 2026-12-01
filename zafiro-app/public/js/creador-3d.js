
import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';
import { mergeGeometries } from 'three/addons/utils/BufferGeometryUtils.js';

function arrancar() {
  const F = window.Floral;
  const { estado, INS, FORMAS_BASE, bus } = F;
  const REDUCED = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const TAU = Math.PI * 2, GOLD = 2.399963229728653;
  const clamp = (x, a = 0, b = 1) => Math.min(b, Math.max(a, x));
  const easeOutBack = x => { const c1 = 1.70158, c3 = c1 + 1; return 1 + c3 * Math.pow(x - 1, 3) + c1 * Math.pow(x - 1, 2); };
  const easeOutCubic = x => 1 - Math.pow(1 - x, 3);
  const easeInOut = x => x < .5 ? 4 * x * x * x : 1 - Math.pow(-2 * x + 2, 3) / 2;
  const smoothstep = (a, b, x) => { const t = clamp((x - a) / (b - a)); return t * t * (3 - 2 * t); };
  function rng(seed) { let s = (seed >>> 0) || 1; return () => { s = (s + 0x6D2B79F5) | 0; let t = Math.imul(s ^ (s >>> 15), 1 | s); t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t; return ((t ^ (t >>> 14)) >>> 0) / 4294967296; }; }
  const V3 = (x = 0, y = 0, z = 0) => new THREE.Vector3(x, y, z);
  const V2 = (x, y) => new THREE.Vector2(x, y);
  const UP = V3(0, 1, 0);
  const M = (x = 0, y = 0, z = 0, rx = 0, ry = 0, rz = 0, sx = 1, sy = sx, sz = sx) =>
    new THREE.Matrix4().compose(V3(x, y, z), new THREE.Quaternion().setFromEuler(new THREE.Euler(rx, ry, rz)), V3(sx, sy, sz));
  const RY = a => new THREE.Matrix4().makeRotationY(a);
  const mul = (...ms) => ms.reduce((acc, m) => acc.multiply(m), new THREE.Matrix4());
  function basisQuat(dir, upHint = UP) {
    const Y = dir.clone().normalize();
    const Z = upHint.clone().addScaledVector(Y, -upHint.dot(Y));
    if (Z.lengthSq() < 1e-6) Z.set(0, 0, 1).addScaledVector(Y, -Y.z);
    Z.normalize();
    const X = new THREE.Vector3().crossVectors(Y, Z);
    return new THREE.Quaternion().setFromRotationMatrix(new THREE.Matrix4().makeBasis(X, Y, Z));
  }
  function paint(geo, color) {
    const c = new THREE.Color(color), n = geo.attributes.position.count, a = new Float32Array(n * 3);
    for (let i = 0; i < n; i++) { a[i * 3] = c.r; a[i * 3 + 1] = c.g; a[i * 3 + 2] = c.b; }
    geo.setAttribute('color', new THREE.BufferAttribute(a, 3));
    return geo;
  }
  const KEEP = ['position', 'normal', 'uv', 'color'];
  function bake(parts) {
    const list = parts.map(({ geo, m }) => {
      const g = geo.index ? geo.toNonIndexed() : geo.clone();
      if (m) g.applyMatrix4(m);
      for (const k of Object.keys(g.attributes)) if (!KEEP.includes(k)) g.deleteAttribute(k);
      if (!g.attributes.normal) g.computeVertexNormals();
      if (!g.attributes.uv) g.setAttribute('uv', new THREE.BufferAttribute(new Float32Array(g.attributes.position.count * 2), 2));
      if (!g.attributes.color) paint(g, '#ffffff');
      g.clearGroups();
      return g;
    });
    const out = mergeGeometries(list, false);
    list.forEach(g => g.dispose());
    return out;
  }
  function disposeTree(o) { o.traverse(c => { if (c.isMesh && !c.userData.shared) c.geometry?.dispose(); }); }
  const stageEl = document.getElementById('crEscena');
  const canvas = document.getElementById('crCanvas');
  let renderer;
  try {
    renderer = new THREE.WebGLRenderer({ canvas, antialias: true, alpha: true });
  } catch (err) {
    F.fail('Este navegador no pudo iniciar WebGL, por eso no se muestra el modelo 3D. El cotizador sigue funcionando.');
    return;
  }
  renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
  renderer.setClearColor(0x000000, 0);
  renderer.toneMapping = THREE.NeutralToneMapping;
  renderer.toneMappingExposure = 1.0;
  renderer.shadowMap.enabled = true;
  renderer.shadowMap.type = THREE.PCFSoftShadowMap;

  const scene = new THREE.Scene();
  const pmrem = new THREE.PMREMGenerator(renderer);
  scene.environment = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;
  scene.environmentIntensity = 0.55;

  const camera = new THREE.PerspectiveCamera(30, 1, 0.1, 100);
  const TARGET = V3(0, 1.5, 0);
  camera.position.set(0, 4, 10);
  const controls = new OrbitControls(camera, canvas);
  controls.target.copy(TARGET);
  controls.enableDamping = true; controls.dampingFactor = .08;
  controls.enablePan = false;
  controls.minDistance = 4; controls.maxDistance = 20;
  controls.minPolarAngle = .18; controls.maxPolarAngle = 1.5;
  controls.autoRotate = !REDUCED; controls.autoRotateSpeed = 1.1;
  controls.rotateSpeed = .8;

  scene.add(new THREE.HemisphereLight(0xfffaf0, 0x334236, 0.75));
  const key = new THREE.DirectionalLight(0xfff1e2, 2.3);
  key.position.set(3.5, 8, 4.5); key.target.position.set(0, 1.2, 0);
  key.castShadow = true; key.shadow.mapSize.set(2048, 2048);
  Object.assign(key.shadow.camera, { left: -4.2, right: 4.2, top: 4.6, bottom: -4.2, near: 1, far: 22 });
  key.shadow.camera.updateProjectionMatrix();
  key.shadow.bias = -0.0004; key.shadow.normalBias = 0.025;
  scene.add(key, key.target);
  const fill = new THREE.DirectionalLight(0xdfe9ff, 0.55); fill.position.set(-5, 3, -2); scene.add(fill);
  const rim = new THREE.DirectionalLight(0xffe0ea, 0.7); rim.position.set(-1, 5, -6); scene.add(rim);
  const world = new THREE.Group(); scene.add(world);
  const podium = new THREE.Mesh(new THREE.CylinderGeometry(2.35, 2.4, .18, 120), new THREE.MeshStandardMaterial({ color: '#e2e3da', roughness: .85 }));
  podium.position.y = -.09; podium.receiveShadow = true; world.add(podium);
  const groove = new THREE.Mesh(new THREE.RingGeometry(2.14, 2.17, 120), new THREE.MeshBasicMaterial({ color: '#000000', transparent: true, opacity: .06, depthWrite: false }));
  groove.rotation.x = -Math.PI / 2; groove.position.y = .002; world.add(groove);

  const memo = fn => { let v; return () => v || (v = fn()); };
  function canvasTex(w, h, draw, { repeat, srgb = true } = {}) {
    const cv = document.createElement('canvas'); cv.width = w; cv.height = h;
    draw(cv.getContext('2d'), w, h);
    const t = new THREE.CanvasTexture(cv);
    if (srgb) t.colorSpace = THREE.SRGBColorSpace;
    if (repeat) { t.wrapS = t.wrapT = THREE.RepeatWrapping; t.repeat.set(repeat[0], repeat[1]); }
    t.anisotropy = Math.min(8, renderer.capabilities.getMaxAnisotropy());
    return t;
  }
  const TEX = {
    seeds: memo(() => canvasTex(512, 512, (c, W, H) => {
      c.fillStyle = '#2a1708'; c.fillRect(0, 0, W, H);
      const N = 1500;
      for (let i = 0; i < N; i++) {
        const k = Math.sqrt(i / N), r = k * 250, a = i * GOLD;
        c.fillStyle = k < .28 ? `hsl(${62 - k * 70} 40% ${20 + k * 26}%)` : k > .88 ? 'hsl(38 85% 42%)' : `hsl(24 55% ${12 + (i % 3) * 5}%)`;
        c.beginPath(); c.arc(256 + r * Math.cos(a), 256 + r * Math.sin(a), 3 + k * 3.4, 0, TAU); c.fill();
      }
    })),
    gres: memo(() => canvasTex(1024, 512, (c, W, H) => {
      const g = c.createLinearGradient(0, 0, 0, H); g.addColorStop(0, '#f1ebdf'); g.addColorStop(1, '#e2d8c5');
      c.fillStyle = g; c.fillRect(0, 0, W, H);
      const R = rng(3);
      for (let i = 0; i < 4200; i++) {
        c.fillStyle = `rgba(${90 + R() * 50 | 0},${62 + R() * 30 | 0},40,${.2 + R() * .55})`;
        c.beginPath(); c.arc(R() * W, R() * H, .4 + R() * 1.8, 0, TAU); c.fill();
      }
    })),
    wicker: memo(() => canvasTex(512, 256, (c, W, H) => {
      c.fillStyle = '#4a3218'; c.fillRect(0, 0, W, H);
      const rows = 8, cols = 8, rh = H / rows, cw = W / cols;
      for (let i = 0; i < rows; i++) {
        const y = i * rh, g = c.createLinearGradient(0, y, 0, y + rh);
        g.addColorStop(0, '#7d5630'); g.addColorStop(.45, '#dcb77c'); g.addColorStop(1, '#7a532c');
        c.fillStyle = g; c.fillRect(0, y + 1.5, W, rh - 3);
      }
      for (let i = 0; i < rows; i++) for (let j = 0; j < cols; j++) {
        if ((i + j) % 2) continue;
        const x = j * cw + cw * .32, w = cw * .36, y = i * rh;
        const g = c.createLinearGradient(x, 0, x + w, 0);
        g.addColorStop(0, '#6e4a26'); g.addColorStop(.5, '#c79c5f'); g.addColorStop(1, '#6a4523');
        c.fillStyle = g; c.fillRect(x, y - 1, w, rh + 2);
      }
    }, { repeat: [10, 3] })),
    moss: memo(() => canvasTex(256, 256, (c, W, H) => {
      c.fillStyle = '#3c4a2a'; c.fillRect(0, 0, W, H);
      const R = rng(4);
      for (let i = 0; i < 2600; i++) { c.fillStyle = `hsl(${70 + R() * 40} ${30 + R() * 20}% ${14 + R() * 22}%)`; c.beginPath(); c.arc(R() * W, R() * H, 1 + R() * 3, 0, TAU); c.fill(); }
    })),
    etiquetaVino: memo(() => canvasTex(512, 256, (c, W, H) => {
      c.fillStyle = '#f3ead8'; c.fillRect(0, 0, W, H);
      c.strokeStyle = '#7a1022'; c.lineWidth = 6; c.strokeRect(14, 14, W - 28, H - 28);
      c.lineWidth = 2; c.strokeRect(26, 26, W - 52, H - 52);
      c.fillStyle = '#7a1022'; c.textAlign = 'center'; c.textBaseline = 'middle';
      c.font = '600 62px Georgia, serif'; c.fillText('Vino tinto', W / 2, H / 2 - 18);
      c.font = 'italic 30px Georgia, serif'; c.fillText('Reserva', W / 2, H / 2 + 42);
    })),
  };

  const MAT = {
    petal: new THREE.MeshPhysicalMaterial({ vertexColors: true, side: THREE.DoubleSide, roughness: .55, sheen: .6, sheenRoughness: .5, sheenColor: new THREE.Color('#ffffff') }),
    leaf: new THREE.MeshStandardMaterial({ vertexColors: true, side: THREE.DoubleSide, roughness: .55 }),
    matte: new THREE.MeshStandardMaterial({ vertexColors: true, side: THREE.DoubleSide, roughness: .88 }),
    stem: new THREE.MeshStandardMaterial({ color: '#4b7837', roughness: .6 }),
    twig: new THREE.MeshStandardMaterial({ color: '#6a6a4c', roughness: .8 }),
    disk: new THREE.MeshStandardMaterial({ map: TEX.seeds(), roughness: .95 }),
    moss: new THREE.MeshStandardMaterial({ map: TEX.moss(), roughness: 1 }),
    water: new THREE.MeshPhysicalMaterial({ color: '#a9dbe4', transparent: true, opacity: .32, roughness: .05, depthWrite: false }),
  };
  const PROF = {
    round: v => Math.pow(Math.sin(Math.PI * (0.05 + 0.95 * Math.pow(v, 1.3))), 0.55),
    point: v => Math.pow(Math.sin(Math.PI * Math.pow(v, 0.85)), 0.9) * (1 - 0.1 * v),
    strap: v => Math.pow(Math.sin(Math.PI * (0.04 + 0.96 * v)), 0.3),
    egg: v => Math.pow(Math.sin(Math.PI * (0.06 + 0.94 * Math.pow(v, 1.15))), 0.5),
  };
  function petalGeo({ w, h, cup = .4, bend = 0, curl = 0, edge = 0, prof = PROF.round, segW = 6, segH = 9, shade = .6, color, tint }) {
    const g = new THREE.PlaneGeometry(1, 1, segW, segH);
    const p = g.attributes.position, n = p.count, col = new Float32Array(n * 3);
    const base = color ? new THREE.Color(color) : null;
    for (let i = 0; i < n; i++) {
      const u = p.getX(i) * 2, v = p.getY(i) + .5, wv = prof(v);
      const z = -cup * u * u * wv * w * .5 + bend * v * v * h
        + curl * Math.pow(Math.max(0, v - .5) * 2, 2) * h * .4
        + edge * Math.pow(Math.abs(u), 3) * v * v * h * .3;
      p.setXYZ(i, u * wv * w * .5, v * h, z);
      const s = shade + (1 - shade) * Math.pow(v, .7);
      const [r, gg, b] = tint ? tint(u, v) : [base.r, base.g, base.b];
      col[i * 3] = r * s; col[i * 3 + 1] = gg * s; col[i * 3 + 2] = b * s;
    }
    g.setAttribute('color', new THREE.BufferAttribute(col, 3));
    g.computeVertexNormals();
    return g;
  }
  const leafTint = (dark, light) => { const a = new THREE.Color(dark), b = new THREE.Color(light); return (u, v) => { const c = a.clone().lerp(b, Math.pow(1 - Math.abs(u), 7) * .75 + v * .15); return [c.r, c.g, c.b]; }; };
  const GEO = {
    stemLeaf: petalGeo({ w: .11, h: .24, cup: .35, bend: -.14, prof: PROF.point, shade: .8, segW: 4, segH: 8, tint: leafTint('#2c6430', '#5d9a49') }),
  };
  function buildRose(def) {
    const pet = [], grn = [], R = rng(7);
    const L = [
      { n: 3, w: .15, h: .17, r: .004, t: -.04, cup: 1.0, bend: -.12, curl: 0, edge: 0, y: .03, sh: .42 },
      { n: 4, w: .20, h: .20, r: .022, t: .12, cup: .85, bend: -.04, curl: .05, edge: .05, y: .02, sh: .48 },
      { n: 5, w: .26, h: .23, r: .042, t: .38, cup: .62, bend: .04, curl: .25, edge: .2, y: .01, sh: .55 },
      { n: 5, w: .31, h: .25, r: .058, t: .70, cup: .46, bend: .10, curl: .45, edge: .35, y: 0, sh: .6 },
      { n: 6, w: .34, h: .25, r: .068, t: 1.0, cup: .36, bend: .14, curl: .6, edge: .45, y: -.01, sh: .65 },
    ];
    let a0 = 0;
    L.forEach(l => {
      const geo = petalGeo({ w: l.w, h: l.h, cup: l.cup, bend: l.bend, curl: l.curl, edge: l.edge, prof: PROF.round, shade: l.sh, color: def.color });
      for (let k = 0; k < l.n; k++) pet.push({ geo, m: mul(RY(a0 + k * TAU / l.n + (R() - .5) * .3), M(0, l.y, l.r, l.t + (R() - .5) * .12)) });
      a0 += GOLD;
    });
    const sep = petalGeo({ w: .07, h: .17, cup: .2, bend: .1, curl: -.2, prof: PROF.point, shade: .7, color: '#3d6b2f', segW: 3, segH: 6 });
    for (let k = 0; k < 5; k++) grn.push({ geo: sep, m: mul(RY(k * TAU / 5 + .3), M(0, -.02, .03, 2.0)) });
    grn.push({ geo: paint(new THREE.SphereGeometry(.065, 14, 10), '#4b7a36'), m: M(0, -.03, 0, 0, 0, 0, 1, .8, 1) });
    return [{ geo: bake(pet), mat: MAT.petal }, { geo: bake(grn), mat: MAT.leaf }];
  }
  function buildSunflower(def) {
    const pet = [], grn = [], R = rng(5);
    const c1 = new THREE.Color(def.color), c2 = c1.clone().lerp(new THREE.Color('#ffffff'), .18);
    const g1 = petalGeo({ w: .1, h: .27, cup: .35, bend: -.05, curl: .15, prof: PROF.point, shade: .7, color: c1, segW: 4, segH: 7 });
    const g2 = petalGeo({ w: .095, h: .24, cup: .4, bend: 0, curl: .1, prof: PROF.point, shade: .7, color: c2, segW: 4, segH: 7 });
    for (let k = 0; k < 20; k++) pet.push({ geo: g1, m: mul(RY(k * TAU / 20), M(0, 0, .15, 1.42 + (R() - .5) * .14)) });
    for (let k = 0; k < 20; k++) pet.push({ geo: g2, m: mul(RY((k + .5) * TAU / 20), M(0, .02, .14, 1.26 + (R() - .5) * .14)) });
    const br = petalGeo({ w: .07, h: .12, cup: .3, prof: PROF.point, shade: .75, color: '#47702f', segW: 3, segH: 5 });
    for (let k = 0; k < 16; k++) grn.push({ geo: br, m: mul(RY(k * TAU / 16 + .1), M(0, -.03, .13, 1.75)) });
    grn.push({ geo: paint(new THREE.SphereGeometry(.17, 24, 10, 0, TAU, Math.PI / 2, Math.PI / 2), '#3f6a2b'), m: M(0, .01, 0, 0, 0, 0, 1, .45, 1) });
    const d = new THREE.SphereGeometry(.165, 48, 10, 0, TAU, 0, Math.PI / 2);
    const dp = d.attributes.position, uv = d.attributes.uv;
    for (let i = 0; i < dp.count; i++) uv.setXY(i, dp.getX(i) / .33 + .5, dp.getZ(i) / .33 + .5);
    d.scale(1, .28, 1); d.translate(0, .012, 0);
    return [{ geo: bake(pet), mat: MAT.petal }, { geo: bake(grn), mat: MAT.leaf }, { geo: bake([{ geo: d }]), mat: MAT.disk }];
  }
  function buildLily(def) {
    const pet = [], st = [];
    const color = new THREE.Color(def.color), white = new THREE.Color('#fffaf8'), lime = new THREE.Color('#cfe08a');
    const tint = (u, v) => {
      const c = white.clone().lerp(color, clamp(Math.pow(1 - Math.min(1, Math.abs(u)), 1.4) * (1.05 - v * .55) + .35));
      if (v < .16) c.lerp(lime, (.16 - v) / .16 * .8);
      return [c.r, c.g, c.b];
    };
    const outer = petalGeo({ w: .15, h: .44, cup: .45, bend: .3, curl: .9, edge: .15, prof: PROF.point, shade: .85, tint, segH: 12 });
    const inner = petalGeo({ w: .19, h: .42, cup: .5, bend: .25, curl: .8, edge: .25, prof: PROF.point, shade: .85, tint, segH: 12 });
    for (let k = 0; k < 3; k++) pet.push({ geo: outer, m: mul(RY(k * TAU / 3), M(0, 0, .03, .5)) });
    for (let k = 0; k < 3; k++) pet.push({ geo: inner, m: mul(RY(k * TAU / 3 + TAU / 6), M(0, .01, .025, .42)) });
    const fil = paint(new THREE.CylinderGeometry(.005, .006, .26, 5).translate(0, .13, 0), '#e6efd0');
    const anth = paint(new THREE.SphereGeometry(.022, 8, 6), '#7a2e10');
    for (let k = 0; k < 6; k++) {
      const base = mul(RY(k * TAU / 6 + .2), M(0, .02, 0, .3));
      st.push({ geo: fil, m: base.clone() });
      st.push({ geo: anth, m: mul(base.clone(), M(0, .26, 0, 0, 0, 0, 1.6, .5, .7)) });
    }
    st.push({ geo: paint(new THREE.CylinderGeometry(.007, .008, .3, 6).translate(0, .15, 0), '#d8e8b8'), m: M(0, .02, 0, .06) });
    st.push({ geo: paint(new THREE.SphereGeometry(.02, 8, 6), '#9bb85a'), m: M(0, .32, .02) });
    return [{ geo: bake(pet), mat: MAT.petal }, { geo: bake(st), mat: MAT.matte }];
  }
  function buildTulip(def) {
    const pet = [], grn = [];
    const outer = petalGeo({ w: .2, h: .3, cup: 1.05, bend: -.12, curl: -.04, edge: .05, prof: PROF.egg, shade: .5, color: def.color });
    const inner = petalGeo({ w: .19, h: .285, cup: 1.1, bend: -.14, prof: PROF.egg, shade: .45, color: new THREE.Color(def.color).multiplyScalar(.88) });
    for (let k = 0; k < 3; k++) pet.push({ geo: outer, m: mul(RY(k * TAU / 3), M(0, 0, .04, .17)) });
    for (let k = 0; k < 3; k++) pet.push({ geo: inner, m: mul(RY(k * TAU / 3 + TAU / 6), M(0, .01, .025, .08)) });
    grn.push({ geo: paint(new THREE.SphereGeometry(.05, 12, 8), '#4b7a36'), m: M(0, 0, 0, 0, 0, 0, 1, .7, 1) });
    return [{ geo: bake(pet), mat: MAT.petal }, { geo: bake(grn), mat: MAT.leaf }];
  }
  function buildDaisy(def) {
    const pet = [], c = [], R = rng(41), hsl = {};
    new THREE.Color(def.color).getHSL(hsl);
    const g = petalGeo({ w: .05, h: .17, cup: .3, bend: -.03, curl: .06, prof: PROF.strap, shade: .82, color: def.color, segW: 3, segH: 6 });
    for (let k = 0; k < 22; k++) pet.push({ geo: g, m: mul(RY(k * TAU / 22 + (R() - .5) * .08), M(0, .005, .05, 1.36 + (R() - .5) * .2)) });
    c.push({ geo: paint(new THREE.SphereGeometry(.06, 20, 8, 0, TAU, 0, Math.PI / 2), hsl.l > .85 ? '#efb21f' : '#5a3a14'), m: M(0, 0, 0, 0, 0, 0, 1, .55, 1) });
    c.push({ geo: paint(new THREE.SphereGeometry(.05, 12, 6, 0, TAU, Math.PI / 2, Math.PI / 2), '#4b7a36'), m: M(0, .005, 0, 0, 0, 0, 1, .6, 1) });
    return [{ geo: bake(pet), mat: MAT.petal }, { geo: bake(c), mat: MAT.matte }];
  }
  function buildHydrangea(def) {
    const R = rng(53), fl = [], base = new THREE.Color(def.color), petal = new THREE.CircleGeometry(1, 4);
    for (let i = 0; i < 70; i++) {
      const a = i * GOLD, el = Math.acos(1 - (i / 70) * 1.1);
      const dir = V3(Math.sin(el) * Math.cos(a), Math.cos(el), Math.sin(el) * Math.sin(a));
      const pos = dir.clone().multiplyScalar(.2).add(V3(0, .02, 0));
      const q = new THREE.Quaternion().setFromUnitVectors(V3(0, 0, 1), dir);
      const col = base.clone().lerp(new THREE.Color('#ffffff'), R() * .35);
      fl.push({ geo: paint(petal.clone(), col), m: new THREE.Matrix4().compose(pos, q, V3(.045, .045, .045)) });
    }
    const core = paint(new THREE.SphereGeometry(.19, 16, 10), base.clone().multiplyScalar(.6));
    return [{ geo: bake(fl), mat: MAT.petal }, { geo: bake([{ geo: core, m: M(0, .02, 0, 0, 0, 0, 1, .8, 1) }]), mat: MAT.matte }];
  }
  function buildEucalyptus(def) {
    const R = rng(29), twig = [], leaves = [];
    const claro = new THREE.Color(def.color), oscuro = claro.clone().multiplyScalar(.75);
    const curve = new THREE.CatmullRomCurve3([V3(0, 0, 0), V3(.03, .26, .02), V3(-.02, .54, -.01), V3(.03, .82, .025)]);
    twig.push({ geo: paint(new THREE.TubeGeometry(curve, 24, .01, 5), '#6e5f58') });
    const disc = new THREE.CircleGeometry(1, 18);
    const dp = disc.attributes.position;
    for (let i = 0; i < dp.count; i++) { const x = dp.getX(i), y = dp.getY(i); dp.setZ(i, (x * x + y * y) * .14); }
    disc.computeVertexNormals();
    for (let i = 0; i < 10; i++) {
      const t = .06 + i * .094, p = curve.getPointAt(Math.min(t, 1)), s = .08 * (1 - t * .45), a = i * Math.PI / 2 + .4;
      for (const sd of [1, -1]) {
        const out = V3(Math.cos(a) * sd, 0, Math.sin(a) * sd);
        const pos = p.clone().addScaledVector(out, s * .95);
        const nrm = out.clone().multiplyScalar(.8).add(V3(0, .6, 0)).normalize();
        const q = new THREE.Quaternion().setFromUnitVectors(V3(0, 0, 1), nrm);
        leaves.push({ geo: paint(disc.clone(), claro.clone().lerp(oscuro, R() * .7)), m: new THREE.Matrix4().compose(pos, q, V3(s, s, s)) });
      }
    }
    return [{ geo: bake(twig), mat: MAT.matte }, { geo: bake(leaves), mat: MAT.matte }];
  }
  function buildGyp(def) {
    const R = rng(17), tw = [], fl = [], ball = new THREE.SphereGeometry(1, 6, 4), base = new THREE.Color(def.color);
    for (let b = 0; b < 9; b++) {
      const a = b * GOLD, el = .15 + R() * .95;
      const tip = V3(Math.sin(el) * Math.cos(a) * .24, .16 + Math.cos(el) * .2, Math.sin(el) * Math.sin(a) * .24);
      const mid = V3(tip.x * .35, .1 + tip.y * .3, tip.z * .35);
      tw.push({ geo: paint(new THREE.TubeGeometry(new THREE.QuadraticBezierCurve3(V3(0, 0, 0), mid, tip), 6, .0045, 4), '#7c9a5b') });
      for (let k = 0; k < 10; k++) {
        const p = tip.clone().add(V3(R() - .5, R() - .3, R() - .5).normalize().multiplyScalar(.02 + R() * .06));
        fl.push({ geo: paint(ball.clone(), base.clone().lerp(new THREE.Color('#ece6d8'), R() * .5)), m: M(p.x, p.y, p.z, 0, 0, 0, .016 + R() * .012) });
      }
    }
    return [{ geo: bake(tw), mat: MAT.leaf }, { geo: bake(fl), mat: MAT.matte }];
  }
  function buildFern(def) {
    const tw = [], lv = [], col = new THREE.Color(def.color);
    const curve = new THREE.CatmullRomCurve3([V3(0, 0, 0), V3(.02, .3, .02), V3(-.02, .6, 0), V3(.05, .85, .03)]);
    tw.push({ geo: paint(new THREE.TubeGeometry(curve, 20, .007, 5), col.clone().multiplyScalar(.7)) });
    const hoja = petalGeo({ w: .06, h: .16, cup: .3, bend: -.08, prof: PROF.point, shade: .75, color: col, segW: 3, segH: 6 });
    for (let i = 0; i < 12; i++) {
      const t = Math.min(.12 + i * .07, 1), p = curve.getPointAt(t), s = 1 - t * .6;
      for (const sd of [1, -1]) {
        const dir = V3(sd, .5, sd * .25).normalize();
        lv.push({ geo: hoja, m: new THREE.Matrix4().compose(p, basisQuat(dir, V3(0, 0, 1)), V3(s, s, s)) });
      }
    }
    return [{ geo: bake(tw), mat: MAT.matte }, { geo: bake(lv), mat: MAT.leaf }];
  }
  function buildMonstera(def) {
    const col = new THREE.Color(def.color);
    const curve = new THREE.CatmullRomCurve3([V3(0, 0, 0), V3(.02, .4, 0), V3(.08, .75, .05)]);
    const tallo = paint(new THREE.TubeGeometry(curve, 16, .01, 5), col.clone().multiplyScalar(.8));
    const hoja = petalGeo({ w: .55, h: .6, cup: .25, bend: -.15, curl: -.05, prof: PROF.egg, shade: .7, segW: 8, segH: 10,
      tint: leafTint(col.clone().multiplyScalar(.7).getStyle(), col.clone().lerp(new THREE.Color('#ffffff'), .15).getStyle()) });
    return [{ geo: bake([{ geo: tallo }]), mat: MAT.matte }, { geo: bake([{ geo: hoja, m: M(.08, .72, .05, .5) }]), mat: MAT.leaf }];
  }
  const BUILD = {
    rose: buildRose, sunflower: buildSunflower, lily: buildLily, tulip: buildTulip, daisy: buildDaisy,
    hydrangea: buildHydrangea, eucalyptus: buildEucalyptus, gyp: buildGyp, fern: buildFern, monstera: buildMonstera,
  };
  const headCache = {};
  function makeHead(def) {
    const tpl = headCache[def.id] || (headCache[def.id] = (BUILD[def.kind] || buildRose)(def));
    const g = new THREE.Group();
    for (const { geo, mat } of tpl) { const m = new THREE.Mesh(geo, mat); m.castShadow = m.receiveShadow = true; m.userData.shared = true; g.add(m); }
    return g;
  }

  const stemsRoot = new THREE.Group(); world.add(stemsRoot);
  class PartCurve extends THREE.Curve {
    constructor(c, g) { super(); this.c = c; this.g = g; }
    getPoint(t, o = new THREE.Vector3()) { return this.c.getPoint(t * this.g, o); }
  }
  class Stem {
    constructor(def, uid, delay = 0) {
      this.def = def; this.uid = uid; this.delay = delay;
      const R = rng(uid * 7919 + 13);
      this.twist = R() * TAU; this.sv = .92 + R() * .16;
      this.jit = V3((R() - .5) * .07, (R() - .5) * .12, (R() - .5) * .07);
      this.group = new THREE.Group(); this.group.visible = false;
      this.tube = new THREE.Mesh(new THREE.BufferGeometry(), def.thin ? MAT.twig : MAT.stem);
      this.tube.castShadow = true;
      this.head = makeHead(def);
      this.group.add(this.tube, this.head);
      this.leaves = [];
      if (def.leaf) {
        const n = R() < .55 ? 2 : 1;
        for (let i = 0; i < n; i++) {
          const m = new THREE.Mesh(GEO.stemLeaf, MAT.leaf); m.castShadow = true; m.userData = { shared: true, lt: .4 + R() * .16 + i * .1, ang: R() * TAU, s: .85 + R() * .35 };
          this.leaves.push(m); this.group.add(m);
        }
      }
      this.grow = 0; this.target = 1; this.dirty = true; this.dead = false;
      stemsRoot.add(this.group);
    }
    setTarget(B, C, P, D) {
      if (!this.P) { this.B = B.clone(); this.C = C.clone(); this.P = P.clone(); this.D = D.clone(); }
      this.Bt = B; this.Ct = C; this.Pt = P; this.Dt = D; this.dirty = true;
    }
    update(dt) {
      if (!this.P) return;
      if (this.delay > 0) { this.delay -= dt; return; }
      const g0 = this.grow;
      if (this.grow < this.target) this.grow = Math.min(this.target, this.grow + dt / (REDUCED ? .15 : .8));
      else if (this.grow > this.target) this.grow = Math.max(this.target, this.grow - dt / .35);
      let moving = false; const k = 1 - Math.exp(-dt * 6);
      for (const [a, b] of [[this.B, this.Bt], [this.C, this.Ct], [this.P, this.Pt], [this.D, this.Dt]]) {
        if (a.distanceToSquared(b) > 1e-8) { a.lerp(b, k); moving = true; } else a.copy(b);
      }
      if (!moving && g0 === this.grow && !this.dirty) return;
      this.dirty = false;
      this.rebuild();
      if (this.target === 0 && this.grow <= 0) this.dead = true;
    }
    rebuild() {
      this.group.visible = this.grow > 0;
      const g = Math.max(.002, easeOutCubic(this.grow));
      const D = this.D.clone().normalize();
      const L = this.B.distanceTo(this.P);
      const curve = new THREE.CubicBezierCurve3(this.B, this.C, this.P.clone().addScaledVector(D, -L * .33), this.P);
      this.tube.geometry.dispose();
      this.tube.geometry = new THREE.TubeGeometry(new PartCurve(curve, g), 22, this.def.thin ? .009 : .017, 6, false);
      const tip = curve.getPoint(g), tan = curve.getTangent(g).normalize();
      this.head.position.copy(tip);
      this.head.quaternion.setFromUnitVectors(UP, tan).multiply(new THREE.Quaternion().setFromAxisAngle(UP, this.twist));
      const hs = easeOutBack(clamp((this.grow - .3) / .7)) * this.sv * (this.def.scale || 1);
      this.head.scale.setScalar(Math.max(hs, 1e-4)); this.head.visible = hs > .002;
      for (const lf of this.leaves) {
        const { lt, ang, s } = lf.userData, vis = smoothstep(lt, lt + .25, g);
        lf.visible = vis > .01; if (!lf.visible) continue;
        const p = curve.getPoint(lt), tn = curve.getTangent(lt);
        const dir = V3(Math.cos(ang), 0, Math.sin(ang)).addScaledVector(tn, .9).normalize();
        lf.position.copy(p); lf.quaternion.copy(basisQuat(dir, UP)); lf.scale.setScalar(vis * s);
      }
    }
    dispose() { this.tube.geometry.dispose(); stemsRoot.remove(this.group); }
  }
  const stems = new Map();
  let VI = null; 

  function relayout() {
    if (!VI) return;
    const act = [...stems.values()].filter(s => s.target > 0);
    const N = act.length; if (!N) return;
    act.sort((a, b) => (a.def.role - b.def.role) || (a.uid - b.uid));
    const Rmax = Math.min(1.15, (.14 + .21 * Math.sqrt(N)) * VI.spread);
    const S = Math.max(1, Rmax * 1.4), yTop = VI.H + 1.08 + Math.min(.18, N * .012), cy = yTop - S;
    const rb = VI.baseR * .4;
    act.forEach((s, i) => {
      const f = N === 1 ? 0 : Math.sqrt(i / (N - 1));
      const r = Rmax * f, th = i * GOLD + .6, c = Math.cos(th), sn = Math.sin(th);
      const P = V3(r * c, cy + Math.sqrt(S * S - r * r), r * sn);
      const D = P.clone().sub(V3(0, cy, 0)).normalize();
      P.addScaledVector(D, s.def.lift || 0).add(s.jit);
      D.add(V3(c, 0, sn).multiplyScalar(s.def.face || 0)).normalize();
      const B = V3(-c * rb * f, .12, -sn * rb * f);
      const C = V3(c * VI.mouthR * .5 * f, VI.H * .92, sn * VI.mouthR * .5 * f);
      s.setTarget(B, C, P, D);
    });
  }
  function syncStems(initial) {
    const want = new Set(estado.stems.map(s => s.uid));
    for (const [uid, s] of stems) if (!want.has(uid) && s.target > 0) { s.target = 0; s.dirty = true; }
    let k = 0;
    for (const st of estado.stems) {
      if (!stems.has(st.uid)) stems.set(st.uid, new Stem(INS[st.id].def, st.uid, initial ? .35 + (k++) * (REDUCED ? 0 : .11) : 0));
    }
    relayout();
  }
  const tweens = new Map();
  function pop(obj, to, dur = .5, done) {
    obj.visible = true;
    tweens.set(obj, { from: obj.scale.x, to, t: 0, dur: REDUCED ? Math.min(dur, .1) : dur, done });
  }
  function updateTweens(dt) {
    for (const [o, tw] of tweens) {
      tw.t += dt;
      const x = clamp(tw.t / tw.dur), e = tw.to > tw.from ? easeOutBack(x) : easeOutCubic(x);
      o.scale.setScalar(Math.max(tw.from + (tw.to - tw.from) * e, 1e-4));
      if (x >= 1) { tweens.delete(o); if (tw.to === 0) o.visible = false; tw.done?.(); }
    }
  }
  function popRoot(child) { const g = new THREE.Group(); g.add(child); g.scale.setScalar(1e-4); g.visible = false; return g; }
  function shadowAll(o, cast = true, recv = true) { o.traverse(c => { if (c.isMesh) { c.castShadow = cast; c.receiveShadow = recv; } }); return o; }
  const vaseMatCache = {};
  function vaseMats(tipo) {
    if (vaseMatCache[tipo]) return vaseMatCache[tipo];
    let outer, inner;
    if (tipo === 'gres') {
      outer = new THREE.MeshPhysicalMaterial({ map: TEX.gres(), roughness: .42, clearcoat: .6, clearcoatRoughness: .35 });
      inner = new THREE.MeshStandardMaterial({ color: '#d6ccb9', roughness: .6 });
    } else if (tipo === 'cristal') {
      outer = inner = new THREE.MeshPhysicalMaterial({ color: '#cfe3de', transmission: .92, thickness: .6, roughness: .06, ior: 1.5, flatShading: true, attenuationColor: new THREE.Color('#4f8f86'), attenuationDistance: .5, specularIntensity: 1, clearcoat: 1, clearcoatRoughness: .05 });
    } else if (tipo === 'mimbre') {
      outer = new THREE.MeshStandardMaterial({ map: TEX.wicker(), roughness: .85 });
      inner = new THREE.MeshStandardMaterial({ map: TEX.wicker(), color: '#bfae92', roughness: .9 });
    } else if (tipo === 'caja') {
      outer = new THREE.MeshPhysicalMaterial({ color: '#C4455A', roughness: .75, sheen: 1, sheenRoughness: .6, sheenColor: new THREE.Color('#F8CDD4') });
      inner = new THREE.MeshStandardMaterial({ color: '#F8CDD4', roughness: .9 });
    } else {
      outer = inner = new THREE.MeshStandardMaterial({ color: '#d9b98c', roughness: .95, side: THREE.DoubleSide, flatShading: true });
    }
    return (vaseMatCache[tipo] = { outer, inner });
  }
  function buildVase(vd) {
    const pts = new THREE.SplineCurve(vd.pts.map(([r, y]) => V2(r, y))).getSpacedPoints(70);
    const top = pts[pts.length - 1], H = top.y, rTop = top.x, t = vd.thick;
    const radiusAt = y => {
      if (y <= pts[0].y) return pts[0].x;
      for (let i = 1; i < pts.length; i++) if (pts[i].y >= y) { const a = pts[i - 1], b = pts[i]; return a.x + (b.x - a.x) * ((y - a.y) / Math.max(1e-6, b.y - a.y)); }
      return rTop;
    };
    const segs = vd.facets || 96, mats = vaseMats(vd.mat), glass = vd.mat === 'cristal';
    const g = new THREE.Group();
    const outer = new THREE.Mesh(new THREE.LatheGeometry([V2(.0005, 0), ...pts], segs), mats.outer);
    const innerPts = [top.clone(), V2(rTop - t * .5, H + t * .4), V2(rTop - t, H)];
    for (let i = pts.length - 2; i >= 0; i--) { const p = pts[i]; if (p.y < t * 1.8) break; innerPts.push(V2(Math.max(.003, p.x - t), p.y)); }
    innerPts.push(V2(.0005, t * 1.8));
    const inner = new THREE.Mesh(new THREE.LatheGeometry(innerPts, segs), mats.inner);
    outer.castShadow = !glass; outer.receiveShadow = inner.receiveShadow = true;
    g.add(outer, inner);
    if (glass) {
      const wy = H * .55, wp = [V2(.0005, wy), V2(radiusAt(wy) - t - .004, wy)];
      for (let i = pts.length - 1; i >= 0; i--) { const p = pts[i]; if (p.y >= wy) continue; if (p.y < t * 1.8) break; wp.push(V2(p.x - t - .004, p.y)); }
      wp.push(V2(.0005, t * 1.8 + .002));
      g.add(new THREE.Mesh(new THREE.LatheGeometry(wp, segs), MAT.water));
       const aristas = new THREE.LineSegments(new THREE.EdgesGeometry(outer.geometry, 20), new THREE.LineBasicMaterial({ color: '#3d6f67', transparent: true, opacity: .5 }));
      g.add(aristas);
    } else if (vd.mat !== 'kraft') {
      const my = H - .08, moss = new THREE.Mesh(new THREE.CircleGeometry(radiusAt(my) - t, 48).rotateX(-Math.PI / 2), MAT.moss);
      moss.position.y = my; moss.receiveShadow = true; g.add(moss);
    }
    if (vd.mat === 'mimbre') {
      const strand = ph => { const p = []; for (let i = 0; i < 360; i++) { const a = i / 360 * TAU, tw = a * 34 + ph, R = rTop + .004 + Math.cos(tw) * .02; p.push(V3(Math.sin(a) * R, H + .01 + Math.sin(tw) * .02, Math.cos(a) * R)); } return new THREE.TubeGeometry(new THREE.CatmullRomCurve3(p, true), 720, .019, 6, true); };
      const rope = new THREE.MeshStandardMaterial({ color: '#c09358', roughness: .8 });
      g.add(shadowAll(new THREE.Mesh(strand(0), rope)), shadowAll(new THREE.Mesh(strand(Math.PI), rope)));
    }
    return { group: g, info: { H, mouthR: rTop - t, baseR: Math.max(.1, pts[0].x - t), radiusAt, spread: vd.spread || 1 } };
  }
  function makeBow(mat, hw, scale = 1) {
    const bow = new THREE.Group();
    const loopGeo = new THREE.CylinderGeometry(.075, .075, hw * 1.7, 32, 1, true).rotateX(Math.PI / 2);
    for (const sd of [-1, 1]) {
      const l = new THREE.Mesh(loopGeo, mat); l.position.set(sd * .085, .015, .02); l.scale.set(1.25, .62, 1); l.rotation.z = sd * .32; bow.add(l);
      const tg = new THREE.PlaneGeometry(hw * 1.6, .26, 1, 8).translate(0, -.13, 0);
      const tp = tg.attributes.position; for (let i = 0; i < tp.count; i++) tp.setZ(i, .035 * Math.sin(-tp.getY(i) * 10));
      tg.computeVertexNormals();
      const tail = new THREE.Mesh(tg, mat); tail.position.set(sd * .025, -.01, .03); tail.rotation.set(0, sd * .2, sd * .38); bow.add(tail);
    }
    const knot = new THREE.Mesh(new THREE.CylinderGeometry(.034, .034, hw * 1.8, 20).rotateX(Math.PI / 2), mat);
    knot.position.z = .03; knot.scale.set(1, .85, 1); bow.add(knot);
    bow.scale.setScalar(scale);
    return shadowAll(bow);
  }
  function heartShape() {
    const s = new THREE.Shape();
    s.moveTo(0, -.5);
    s.bezierCurveTo(.12, -.35, .5, -.12, .5, .15);
    s.bezierCurveTo(.5, .42, .22, .52, 0, .3);
    s.bezierCurveTo(-.22, .52, -.5, .42, -.5, .15);
    s.bezierCurveTo(-.5, -.12, -.12, -.35, 0, -.5);
    return s;
  }
  function buildChocolates() {
    const g = new THREE.Group(), hs = heartShape();
    const red = new THREE.MeshPhysicalMaterial({ color: '#94122d', roughness: .42, clearcoat: .6, clearcoatRoughness: .3 });
    const lidMat = new THREE.MeshPhysicalMaterial({ color: '#b5173d', roughness: .38, clearcoat: .8, clearcoatRoughness: .25 });
    const gold = new THREE.MeshStandardMaterial({ color: '#d8b04a', metalness: .8, roughness: .3, side: THREE.DoubleSide });
    const body = new THREE.ExtrudeGeometry(hs, { depth: .42, bevelEnabled: true, bevelThickness: .03, bevelSize: .03, bevelSegments: 3, curveSegments: 28 });
    body.rotateX(-Math.PI / 2); body.scale(.62, .62, .62); body.computeBoundingBox(); body.translate(0, -body.boundingBox.min.y, 0); body.computeBoundingBox();
    const lid = new THREE.ExtrudeGeometry(hs, { depth: .1, bevelEnabled: true, bevelThickness: .03, bevelSize: .035, bevelSegments: 3, curveSegments: 28 });
    lid.rotateX(-Math.PI / 2); lid.scale(.66, .66, .66); lid.computeBoundingBox();
    const lidM = new THREE.Mesh(lid, lidMat); lidM.position.y = body.boundingBox.max.y - lid.boundingBox.min.y - .03;
    g.add(new THREE.Mesh(body, red), lidM);
    const topY = lidM.position.y + lid.boundingBox.max.y + .004;
    for (const a of [.6, -.6]) { const s = new THREE.Mesh(new THREE.BoxGeometry(.58, .01, .045), gold); s.position.set(0, topY, .02); s.rotation.y = a; g.add(s); }
    const bow = makeBow(gold, .04, .55); bow.rotation.x = -Math.PI / 2 + .35; bow.position.set(0, topY + .02, .02); g.add(bow);
    return shadowAll(g);
  }
  let paw;
  function buildBear() {
    const g = new THREE.Group();
    const fur = new THREE.MeshPhysicalMaterial({ color: '#a8774b', roughness: 1, sheen: 1, sheenRoughness: .8, sheenColor: new THREE.Color('#f1d3a8') });
    const light = new THREE.MeshPhysicalMaterial({ color: '#e3c49c', roughness: 1, sheen: 1, sheenRoughness: .8, sheenColor: new THREE.Color('#fff1dc') });
    const dark = new THREE.MeshStandardMaterial({ color: '#1d1512', roughness: .3 });
    const bowMat = new THREE.MeshPhysicalMaterial({ color: '#b1245d', roughness: .35, sheen: 1, sheenColor: new THREE.Color('#ffb3cc') });
    const sph = new THREE.SphereGeometry(1, 28, 20);
    const S = (r, mat, x, y, z, sx = 1, sy = 1, sz = 1) => { const m = new THREE.Mesh(sph, mat); m.position.set(x, y, z); m.scale.set(r * sx, r * sy, r * sz); g.add(m); return m; };
    S(.3, fur, 0, .33, 0, 1, 1.08, .92);
    S(.2, light, 0, .3, .15, 1, 1.15, .6);
    S(.23, fur, 0, .8, .02);
    S(.1, light, 0, .75, .2, 1.15, .85, .85);
    S(.032, dark, 0, .79, .29, 1.2, .9, .9);
    S(.026, dark, -.085, .86, .2); S(.026, dark, .085, .86, .2);
    for (const sd of [-1, 1]) {
      S(.085, fur, sd * .17, .98, 0, 1, 1, .55); S(.05, light, sd * .17, .98, .03, 1, 1, .4);
      const arm = new THREE.Mesh(new THREE.CapsuleGeometry(.075, .2, 6, 14), fur);
      arm.position.set(sd * .28, .42, .08); arm.rotation.set(-.6, 0, sd * .55); g.add(arm);
      const leg = new THREE.Mesh(new THREE.CapsuleGeometry(.09, .16, 6, 14), fur);
      leg.position.set(sd * .16, .1, .2); leg.rotation.x = Math.PI / 2 - .15; g.add(leg);
      S(.07, light, sd * .16, .1, .34, 1, 1, .35);
      const wing = new THREE.Mesh(new THREE.ConeGeometry(.05, .1, 12).rotateZ(sd * Math.PI / 2), bowMat);
      wing.position.set(sd * .055, .6, .2); g.add(wing);
    }
    S(.028, bowMat, 0, .6, .21);
    paw = new THREE.Object3D(); paw.position.set(.36, .3, .22); g.add(paw);
    return shadowAll(g);
  }
  function buildBalloon() {
    const g = new THREE.Group();
    const geo = new THREE.ExtrudeGeometry(heartShape(), { depth: .16, bevelEnabled: true, bevelThickness: .16, bevelSize: .13, bevelSegments: 10, curveSegments: 36 });
    geo.center(); geo.scale(.85, .85, .85);
    const mat = new THREE.MeshPhysicalMaterial({ color: '#e0244e', metalness: .55, roughness: .16, clearcoat: 1, clearcoatRoughness: .08 });
    const heart = new THREE.Mesh(geo, mat); g.add(heart);
    geo.computeBoundingBox();
    const knot = new THREE.Mesh(new THREE.ConeGeometry(.03, .06, 10), mat); knot.position.y = geo.boundingBox.min.y - .005; g.add(knot);
    g.userData.tipY = geo.boundingBox.min.y - .03;
    return shadowAll(g, true, false);
  }
  function buildWine() {
    const g = new THREE.Group();
    const perfil = [[0, 0], [.13, 0], [.14, .02], [.14, .62], [.13, .70], [.08, .80], [.05, .86], [.045, 1.02], [.05, 1.04], [.05, 1.06], [0, 1.06]];
    const vidrio = new THREE.MeshPhysicalMaterial({ color: '#1f3b22', roughness: .12, metalness: .1, clearcoat: 1, clearcoatRoughness: .05 });
    const botella = new THREE.Mesh(new THREE.LatheGeometry(perfil.map(([r, y]) => V2(r, y)), 48), vidrio);
    const capsula = new THREE.Mesh(new THREE.CylinderGeometry(.052, .052, .16, 32), new THREE.MeshStandardMaterial({ color: '#7a1022', metalness: .6, roughness: .35 }));
    capsula.position.y = .98;
    const etiqueta = new THREE.Mesh(
      new THREE.CylinderGeometry(.142, .142, .26, 48, 1, true, -Math.PI * .45, Math.PI * .9),
      new THREE.MeshStandardMaterial({ map: TEX.etiquetaVino(), roughness: .8, side: THREE.DoubleSide })
    );
    etiqueta.position.y = .34;
    g.add(botella, capsula, etiqueta);
    return shadowAll(g);
  }
  let vaseRoot = null, vaseForma = null;
  const chocoRoot = popRoot(buildChocolates()); chocoRoot.children[0].rotation.y = -.55; chocoRoot.position.set(1.45, 0, .85); world.add(chocoRoot);
  const bearRoot = popRoot(buildBear()); bearRoot.children[0].scale.setScalar(1.1); bearRoot.children[0].rotation.y = .5; bearRoot.position.set(-1.5, 0, .78); world.add(bearRoot);
  const balloonRoot = popRoot(buildBalloon()); balloonRoot.position.set(-1.4, 2.9, -.95); world.add(balloonRoot);
  const wineRoot = popRoot(buildWine()); wineRoot.children[0].scale.setScalar(1.15); wineRoot.children[0].rotation.y = -.3; wineRoot.position.set(1.6, 0, -.55); world.add(wineRoot);
  const weight = new THREE.Mesh(new THREE.CylinderGeometry(.07, .08, .1, 20), new THREE.MeshStandardMaterial({ color: '#d8b04a', metalness: .7, roughness: .3 }));
  weight.position.set(-1.35, .05, .3); weight.castShadow = true; weight.visible = false; world.add(weight);
  const stringMesh = new THREE.Mesh(new THREE.BufferGeometry(), new THREE.MeshStandardMaterial({ color: '#f4f1ea', roughness: .6 }));
  stringMesh.visible = false; world.add(stringMesh);
  const extraObj = { chocolates: chocoRoot, osito: bearRoot, globo: balloonRoot, vino: wineRoot };

  function setVase(forma) {
    if (!forma || forma === vaseForma) return;
    vaseForma = forma;
    if (vaseRoot) { const old = vaseRoot; pop(old, 0, .22, () => { world.remove(old); disposeTree(old); }); }
    const { group, info } = buildVase(FORMAS_BASE[forma]);
    VI = info; vaseRoot = popRoot(group); world.add(vaseRoot); pop(vaseRoot, 1, .6);
  }
  function syncExtras() {
    const encendidos = new Set();
    for (const [id, n] of Object.entries(estado.comps)) if (n > 0 && INS[id]?.extra) encendidos.add(INS[id].extra);
    for (const [k, o] of Object.entries(extraObj)) {
      const on = encendidos.has(k);
      if (on && !o.userData.on) { o.userData.on = true; pop(o, 1, .6); }
      else if (!on && o.userData.on) { o.userData.on = false; pop(o, 0, .28); }
    }
  }
  function syncAll(initial) {
    setVase(INS[estado.base]?.forma);
    syncExtras();
    syncStems(initial);
  }
  const ELEV = THREE.MathUtils.degToRad(12);
  function homeDistance() {
    const tv = Math.tan(THREE.MathUtils.degToRad(camera.fov / 2));
    return clamp(Math.max(2.2 / tv, 2.65 / (tv * camera.aspect)), 6.5, 18);
  }
  const homePos = (d = homeDistance()) => V3(0, TARGET.y + Math.sin(ELEV) * d, Math.cos(ELEV) * d);
  let camTw = null;
  function flyTo(pos, dur = .9) {
    const s0 = new THREE.Spherical().setFromVector3(camera.position.clone().sub(controls.target));
    const s1 = new THREE.Spherical().setFromVector3(pos.clone().sub(TARGET));
    let dT = s1.theta - s0.theta; dT = ((dT + Math.PI) % TAU + TAU) % TAU - Math.PI;
    camTw = { s0, s1, dT, t0: controls.target.clone(), t: 0, dur: REDUCED ? .01 : dur };
  }
  controls.addEventListener('start', () => { camTw = null; document.getElementById('crPista').classList.add('cr-oculta'); });

  function resize() {
    const r = stageEl.getBoundingClientRect(), w = Math.max(1, Math.round(r.width)), h = Math.max(1, Math.round(r.height));
    renderer.setSize(w, h, false); camera.aspect = w / h; camera.updateProjectionMatrix();
  }
  let sized = false;
  new ResizeObserver(() => {
    resize();
    if (!sized) { sized = true; camera.position.copy(homePos(homeDistance() * 1.35)).add(V3(0, .6, 0)); flyTo(homePos(), 1.6); }
  }).observe(stageEl);
  resize();
  const clock = new THREE.Clock(); let first = true;
  const _a = V3(), _b = V3();
  function animateExtras(t) {
    if (balloonRoot.visible) {
      balloonRoot.children[0].position.y = Math.sin(t * 1.3) * .06;
      balloonRoot.children[0].rotation.set(Math.sin(t * .9) * .05, .35 + Math.sin(t * .6) * .18, Math.sin(t * 1.1) * .05);
      balloonRoot.updateMatrixWorld(true);
      _a.set(0, balloonRoot.children[0].userData.tipY, 0); balloonRoot.children[0].localToWorld(_a);
      const bearOn = bearRoot.visible && bearRoot.scale.x > .5;
      if (bearOn) { bearRoot.updateMatrixWorld(true); paw.getWorldPosition(_b); } else _b.set(-1.35, .1, .3);
      weight.visible = !bearOn && balloonRoot.scale.x > .2;
      const mid = _a.clone().lerp(_b, .5).add(V3(.12 + Math.sin(t * .8) * .05, 0, .05));
      stringMesh.geometry.dispose();
      stringMesh.geometry = new THREE.TubeGeometry(new THREE.CatmullRomCurve3([_a.clone(), mid, _b.clone()]), 30, .005, 4, false);
      stringMesh.visible = balloonRoot.scale.x > .3;
    } else { stringMesh.visible = false; weight.visible = false; }
  }
  renderer.setAnimationLoop(() => {
    const dt = Math.min(clock.getDelta(), 1 / 20), t = clock.elapsedTime;
    if (camTw) {
      camTw.t += dt; const x = easeInOut(clamp(camTw.t / camTw.dur));
      const s = new THREE.Spherical(
        THREE.MathUtils.lerp(camTw.s0.radius, camTw.s1.radius, x),
        THREE.MathUtils.lerp(camTw.s0.phi, camTw.s1.phi, x),
        camTw.s0.theta + camTw.dT * x);
      controls.target.lerpVectors(camTw.t0, TARGET, x);
      camera.position.setFromSpherical(s).add(controls.target);
      if (x >= 1) camTw = null;
    }
    controls.update(dt);
    for (const [uid, s] of stems) { s.update(dt); if (s.dead) { s.dispose(); stems.delete(uid); } }
    updateTweens(dt);
    animateExtras(t);
    renderer.render(scene, camera);
    if (first) { first = false; F.ready(); }
  });
  syncAll(true);
  bus.addEventListener('cambio', () => syncAll(false));

  window.Floral3D = {
    snapshot() { renderer.render(scene, camera); try { return renderer.domElement.toDataURL('image/png'); } catch { return null; } },
    home() { flyTo(homePos()); },
    setAutoRotate(on) { controls.autoRotate = on; },
  };
}
if (window.Floral?.listo) arrancar();
else window.addEventListener('floral:listo', arrancar, { once: true });