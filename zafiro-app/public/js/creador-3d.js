/* Creador 3D · vista three.js del arreglo.
 * Lee el estado y el catálogo de window.Floral (creador.js). Todo lo que se dibuja sale del catálogo de la BD:
 *  - bases: forma por formato del arreglo y tamaño por detalles_base (diámetro y altura en cm);
 *  - flores / follajes: modelo por clave_procedural o SKU, color por color_hex, escala por modelos_3d.escala
 *    y archivo .glb cuando el modelo 3D activo es de tipo glb;
 *  - complementos: modelo por clave_procedural o SKU; cualquier otro complemento se muestra como regalo;
 *  - tarjeta: plantillas_tarjeta (fuente, color e imagen de fondo) con el texto que escribe el cliente. */

import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';
import { mergeGeometries } from 'three/addons/utils/BufferGeometryUtils.js';
import { RoundedBoxGeometry } from 'three/addons/geometries/RoundedBoxGeometry.js';
import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js';

function arrancar() {
  const F = window.Floral;
  const { estado, INS, bus } = F;
  const REDUCED = matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ================= Utilidades ================= */
  const TAU = Math.PI * 2, GOLD = 2.399963229728653;
  const CM = 0.064;                                   // unidades 3D por centímetro
  const clamp = (x, a = 0, b = 1) => Math.min(b, Math.max(a, x));
  const lerp = (a, b, t) => a + (b - a) * t;
  const easeOutBack = x => { const c1 = 1.70158, c3 = c1 + 1; return 1 + c3 * Math.pow(x - 1, 3) + c1 * Math.pow(x - 1, 2); };
  const easeOutCubic = x => 1 - Math.pow(1 - x, 3);
  const easeInOut = x => x < .5 ? 4 * x * x * x : 1 - Math.pow(-2 * x + 2, 3) / 2;
  const smoothstep = (a, b, x) => { const t = clamp((x - a) / (b - a)); return t * t * (3 - 2 * t); };
  function rng(seed) { let s = (seed >>> 0) || 1; return () => { s = (s + 0x6D2B79F5) | 0; let t = Math.imul(s ^ (s >>> 15), 1 | s); t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t; return ((t ^ (t >>> 14)) >>> 0) / 4294967296; }; }
  const V3 = (x = 0, y = 0, z = 0) => new THREE.Vector3(x, y, z);
  const V2 = (x, y) => new THREE.Vector2(x, y);
  const UP = V3(0, 1, 0), ZZ = V3(0, 0, 1);
  const M = (x = 0, y = 0, z = 0, rx = 0, ry = 0, rz = 0, sx = 1, sy = sx, sz = sx) =>
    new THREE.Matrix4().compose(V3(x, y, z), new THREE.Quaternion().setFromEuler(new THREE.Euler(rx, ry, rz)), V3(sx, sy, sz));
  const RY = a => new THREE.Matrix4().makeRotationY(a);
  const mul = (...ms) => ms.reduce((acc, m) => acc.multiply(m), new THREE.Matrix4());
  const C = c => (c instanceof THREE.Color ? c.clone() : new THREE.Color(c));
  function tono(c, { h = 0, s = 1, l = 1 } = {}) { const o = {}; C(c).getHSL(o); return new THREE.Color().setHSL((o.h + h + 1) % 1, clamp(o.s * s), clamp(o.l * l)); }
  const luz = c => { const o = {}; C(c).getHSL(o); return o.l; };
  const rgbArr = c => [c.r, c.g, c.b];

  // Cuaternión que lleva +Y local a "dir" y +Z local hacia "upHint"
  function basisQuat(dir, upHint = UP) {
    const Y = dir.clone().normalize();
    const Z = upHint.clone().addScaledVector(Y, -upHint.dot(Y));
    if (Z.lengthSq() < 1e-6) Z.set(1, 0, 0).addScaledVector(Y, -Y.x);
    Z.normalize();
    const X = new THREE.Vector3().crossVectors(Y, Z);
    return new THREE.Quaternion().setFromRotationMatrix(new THREE.Matrix4().makeBasis(X, Y, Z));
  }
  // Cuaternión que lleva +Z local a "cara" y +Y local hacia "arriba"
  function faceQuat(cara, arriba = UP) {
    const Z = cara.clone().normalize();
    const Y = arriba.clone().addScaledVector(Z, -arriba.dot(Z));
    if (Y.lengthSq() < 1e-6) Y.set(0, 0, 1);
    Y.normalize();
    const X = new THREE.Vector3().crossVectors(Y, Z);
    return new THREE.Quaternion().setFromRotationMatrix(new THREE.Matrix4().makeBasis(X, Y, Z));
  }
  const Mq = (pos, q, s = 1) => new THREE.Matrix4().compose(pos, q, typeof s === 'number' ? V3(s, s, s) : s);

  function paint(geo, color) {
    const c = C(color), n = geo.attributes.position.count, a = new Float32Array(n * 3);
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
  function disposeTree(o) { o.traverse(c => { if ((c.isMesh || c.isLineSegments) && !c.userData.shared) c.geometry?.dispose(); }); }
  function shadowAll(o, cast = true, recv = true) { o.traverse(c => { if (c.isMesh) { c.castShadow = cast; c.receiveShadow = recv; } }); return o; }

  /* ================= Render, cámara y luces ================= */
  const stageEl = document.getElementById('crEscena');
  const canvas = document.getElementById('crCanvas');
  let renderer;
  try {
    renderer = new THREE.WebGLRenderer({ canvas, antialias: true, alpha: true, preserveDrawingBuffer: false });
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
  scene.environmentIntensity = 0.6;

  const camera = new THREE.PerspectiveCamera(30, 1, 0.05, 200);
  const TARGET = V3(0, 1.5, 0);
  camera.position.set(0, 4, 10);
  const controls = new OrbitControls(camera, canvas);
  controls.target.copy(TARGET);
  controls.enableDamping = true; controls.dampingFactor = .08;
  controls.enablePan = false;
  controls.minDistance = 1.0; controls.maxDistance = 24;
  controls.minPolarAngle = .12; controls.maxPolarAngle = 1.52;
  let autoGiro = !REDUCED;
  controls.autoRotate = autoGiro; controls.autoRotateSpeed = 1.0;
  controls.rotateSpeed = .8;

  scene.add(new THREE.HemisphereLight(0xfffaf0, 0x334236, 0.7));
  const key = new THREE.DirectionalLight(0xfff1e2, 2.4);
  key.position.set(3.5, 8, 4.5); key.target.position.set(0, 1.2, 0);
  key.castShadow = true; key.shadow.mapSize.set(2048, 2048);
  Object.assign(key.shadow.camera, { left: -4.2, right: 4.2, top: 4.6, bottom: -4.2, near: .5, far: 30 });
  key.shadow.camera.updateProjectionMatrix();
  key.shadow.bias = -0.0003; key.shadow.normalBias = 0.02; key.shadow.radius = 3;
  scene.add(key, key.target);
  const fill = new THREE.DirectionalLight(0xdfe9ff, 0.5); fill.position.set(-5, 3, -2); scene.add(fill);
  const rim = new THREE.DirectionalLight(0xffe0ea, 0.85); rim.position.set(-1, 5, -6); scene.add(rim);
  const world = new THREE.Group(); scene.add(world);

  /* ================= Texturas (canvas) ================= */
  const memo = fn => { let v; return () => v || (v = fn()); };
  function canvasTex(w, h, draw, { repeat, srgb = true } = {}) {
    const cv = document.createElement('canvas'); cv.width = w; cv.height = h;
    draw(cv.getContext('2d'), w, h);
    const t = new THREE.CanvasTexture(cv);
    if (srgb) t.colorSpace = THREE.SRGBColorSpace;
    t.wrapS = t.wrapT = THREE.RepeatWrapping;
    if (repeat) t.repeat.set(repeat[0], repeat[1]);
    t.anisotropy = Math.min(8, renderer.capabilities.getMaxAnisotropy());
    return t;
  }
  const TEX = {
    petalo: memo(() => canvasTex(256, 256, (c, W, H) => {
      c.fillStyle = '#fff'; c.fillRect(0, 0, W, H);
      const g = c.createLinearGradient(0, H, 0, 0); g.addColorStop(0, 'rgba(40,10,20,.2)'); g.addColorStop(.4, 'rgba(0,0,0,0)');
      c.fillStyle = g; c.fillRect(0, 0, W, H);
      const R = rng(11);
      for (let i = 0; i < 30; i++) {
        const x0 = W / 2 + (R() - .5) * 24, x1 = W * (i / 29) + (R() - .5) * 8, cx = (x0 + x1) / 2 + (R() - .5) * 30;
        c.strokeStyle = `rgba(70,30,45,${.04 + R() * .05})`; c.lineWidth = .8 + R() * 1.6;
        c.beginPath(); c.moveTo(x0, H); c.quadraticCurveTo(cx, H * .55, x1, -4); c.stroke();
      }
      for (let i = 0; i < 600; i++) { c.fillStyle = `rgba(255,255,255,${R() * .06})`; c.fillRect(R() * W, R() * H, 2, 2); }
    })),
    hoja: memo(() => canvasTex(256, 512, (c, W, H) => {
      c.fillStyle = '#e4e4e4'; c.fillRect(0, 0, W, H);
      const R = rng(12);
      for (let i = 0; i < 1500; i++) { c.fillStyle = `rgba(0,0,0,${R() * .035})`; c.fillRect(R() * W, R() * H, 3, 3); }
      c.strokeStyle = 'rgba(255,255,255,.6)'; c.lineWidth = 3;
      for (let i = 0; i < 13; i++) {
        const y = H * (.1 + i * .066);
        for (const s of [-1, 1]) { c.beginPath(); c.moveTo(W / 2, y + 26); c.quadraticCurveTo(W / 2 + s * W * .22, y + 4, W / 2 + s * W * .5, y - 46); c.stroke(); }
      }
      const g = c.createLinearGradient(W / 2 - 8, 0, W / 2 + 8, 0); g.addColorStop(0, 'rgba(255,255,255,0)'); g.addColorStop(.5, '#fff'); g.addColorStop(1, 'rgba(255,255,255,0)');
      c.fillStyle = g; c.fillRect(W / 2 - 8, 0, 16, H);
    })),
    semillas: memo(() => canvasTex(512, 512, (c, W, H) => {
      c.fillStyle = '#2a1708'; c.fillRect(0, 0, W, H);
      const N = 1700;
      for (let i = 0; i < N; i++) {
        const k = Math.sqrt(i / N), r = k * 250, a = i * GOLD;
        c.fillStyle = k < .26 ? `hsl(${64 - k * 70} 42% ${18 + k * 30}%)` : k > .9 ? 'hsl(38 88% 46%)' : `hsl(24 55% ${11 + (i % 3) * 5}%)`;
        c.beginPath(); c.arc(256 + r * Math.cos(a), 256 + r * Math.sin(a), 2.8 + k * 3.2, 0, TAU); c.fill();
      }
    })),
    flosculos: memo(() => canvasTex(256, 256, (c, W, H) => {
      c.fillStyle = '#d6d6d6'; c.fillRect(0, 0, W, H);
      const N = 520;
      for (let i = 0; i < N; i++) {
        const k = Math.sqrt(i / N), r = k * 125, a = i * GOLD;
        c.fillStyle = `rgba(255,255,255,${.5 + (i % 3) * .2})`;
        c.beginPath(); c.arc(128 + r * Math.cos(a), 128 + r * Math.sin(a), 2.4 + k * 1.6, 0, TAU); c.fill();
        c.fillStyle = 'rgba(0,0,0,.18)'; c.beginPath(); c.arc(128 + r * Math.cos(a) + 1, 128 + r * Math.sin(a) + 1, 1, 0, TAU); c.fill();
      }
    })),
    gres: memo(() => canvasTex(1024, 512, (c, W, H) => {
      const g = c.createLinearGradient(0, 0, 0, H); g.addColorStop(0, '#f4efe4'); g.addColorStop(1, '#e2d8c5');
      c.fillStyle = g; c.fillRect(0, 0, W, H);
      const R = rng(3);
      for (let i = 0; i < 4200; i++) {
        c.fillStyle = `rgba(${90 + R() * 50 | 0},${62 + R() * 30 | 0},40,${.15 + R() * .5})`;
        c.beginPath(); c.arc(R() * W, R() * H, .4 + R() * 1.6, 0, TAU); c.fill();
      }
      for (let i = 0; i < 14; i++) { c.strokeStyle = `rgba(150,120,90,${.05 + R() * .05})`; c.lineWidth = 2 + R() * 3; c.beginPath(); c.moveTo(0, R() * H); c.bezierCurveTo(W * .3, R() * H, W * .6, R() * H, W, R() * H); c.stroke(); }
    })),
    mimbre: memo(() => canvasTex(512, 256, (c, W, H) => {
      c.fillStyle = '#3e2914'; c.fillRect(0, 0, W, H);
      const rows = 8, cols = 8, rh = H / rows, cw = W / cols;
      for (let i = 0; i < rows; i++) {
        const y = i * rh, g = c.createLinearGradient(0, y, 0, y + rh);
        g.addColorStop(0, '#7d5630'); g.addColorStop(.45, '#e2bf86'); g.addColorStop(1, '#7a532c');
        c.fillStyle = g; c.fillRect(0, y + 1.5, W, rh - 3);
      }
      for (let i = 0; i < rows; i++) for (let j = 0; j < cols; j++) {
        if ((i + j) % 2) continue;
        const x = j * cw + cw * .32, w = cw * .36, y = i * rh;
        const g = c.createLinearGradient(x, 0, x + w, 0);
        g.addColorStop(0, '#6e4a26'); g.addColorStop(.5, '#cfa565'); g.addColorStop(1, '#6a4523');
        c.fillStyle = g; c.fillRect(x, y - 1, w, rh + 2);
      }
      const R = rng(8);
      for (let i = 0; i < 500; i++) { c.strokeStyle = `rgba(60,35,10,${R() * .25})`; c.lineWidth = 1; const x = R() * W, y = R() * H; c.beginPath(); c.moveTo(x, y); c.lineTo(x + 8 + R() * 10, y + (R() - .5) * 2); c.stroke(); }
    }, { repeat: [10, 3] })),
    musgo: memo(() => canvasTex(256, 256, (c, W, H) => {
      c.fillStyle = '#3c4a2a'; c.fillRect(0, 0, W, H);
      const R = rng(4);
      for (let i = 0; i < 3000; i++) { c.fillStyle = `hsl(${70 + R() * 40} ${30 + R() * 20}% ${14 + R() * 24}%)`; c.beginPath(); c.arc(R() * W, R() * H, 1 + R() * 3, 0, TAU); c.fill(); }
    }, { repeat: [2, 2] })),
    lino: memo(() => canvasTex(256, 256, (c, W, H) => {
      c.fillStyle = '#f3f3f3'; c.fillRect(0, 0, W, H);
      const R = rng(21);
      for (let y = 0; y < H; y += 2) { c.fillStyle = `rgba(0,0,0,${.03 + R() * .05})`; c.fillRect(0, y, W, 1); }
      for (let x = 0; x < W; x += 2) { c.fillStyle = `rgba(255,255,255,${.05 + R() * .08})`; c.fillRect(x, 0, 1, H); }
      for (let i = 0; i < 200; i++) { c.fillStyle = `rgba(0,0,0,${R() * .05})`; c.fillRect(R() * W, R() * H, 4 + R() * 10, 1); }
    }, { repeat: [10, 3] })),
    papel: memo(() => canvasTex(512, 512, (c, W, H) => {
      c.fillStyle = '#fbfaf7'; c.fillRect(0, 0, W, H);
      const R = rng(31);
      for (let i = 0; i < 70; i++) {
        const x = R() * W, w = 6 + R() * 30, g = c.createLinearGradient(x, 0, x + w, 0);
        g.addColorStop(0, 'rgba(0,0,0,0)'); g.addColorStop(.5, `rgba(0,0,0,${.012 + R() * .02})`); g.addColorStop(1, 'rgba(0,0,0,0)');
        c.fillStyle = g; c.fillRect(x, 0, w, H);
      }
      for (let i = 0; i < 2600; i++) { c.strokeStyle = `rgba(120,100,80,${R() * .08})`; c.lineWidth = .7; const x = R() * W, y = R() * H, a = R() * TAU; c.beginPath(); c.moveTo(x, y); c.lineTo(x + Math.cos(a) * 7, y + Math.sin(a) * 7); c.stroke(); }
    })),
    podio: memo(() => canvasTex(512, 512, (c, W, H) => {
      c.fillStyle = '#ffffff'; c.fillRect(0, 0, W, H);
      const R = rng(5);
      for (let i = 0; i < 9000; i++) { c.fillStyle = R() < .5 ? `rgba(0,0,0,${R() * .035})` : `rgba(255,255,255,${R() * .05})`; c.fillRect(R() * W, R() * H, 1 + R() * 2, 1 + R() * 2); }
    }, { repeat: [3, 3] })),
    sombra: memo(() => canvasTex(256, 256, (c, W, H) => {
      const g = c.createRadialGradient(W / 2, H / 2, 0, W / 2, H / 2, W / 2);
      g.addColorStop(0, 'rgba(20,30,18,.55)'); g.addColorStop(.45, 'rgba(20,30,18,.25)'); g.addColorStop(1, 'rgba(20,30,18,0)');
      c.fillStyle = g; c.fillRect(0, 0, W, H);
    })),
    yute: memo(() => canvasTex(128, 128, (c, W, H) => {
      c.fillStyle = '#6f5636'; c.fillRect(0, 0, W, H);
      for (let y = 0; y < H; y += 8) { const g = c.createLinearGradient(0, y, 0, y + 8); g.addColorStop(0, '#9c7b4e'); g.addColorStop(.5, '#e0c393'); g.addColorStop(1, '#8a6b40'); c.fillStyle = g; c.fillRect(0, y + 1, W, 6); }
      for (let x = 0; x < W; x += 8) for (let y = 0; y < H; y += 16) { const oy = (x / 8) % 2 ? 8 : 0; const g = c.createLinearGradient(x, 0, x + 8, 0); g.addColorStop(0, '#8e6f43'); g.addColorStop(.5, '#d8bb8a'); g.addColorStop(1, '#7f6139'); c.fillStyle = g; c.fillRect(x + 1, y + oy, 6, 8); }
      const R = rng(9); for (let i = 0; i < 300; i++) { c.strokeStyle = `rgba(240,220,180,${R() * .4})`; c.beginPath(); const x = R() * W, y = R() * H; c.moveTo(x, y); c.lineTo(x + (R() - .5) * 10, y + (R() - .5) * 10); c.stroke(); }
    })),
    grosgrain: memo(() => canvasTex(64, 64, (c, W, H) => {
      c.fillStyle = '#fff'; c.fillRect(0, 0, W, H);
      for (let x = 0; x < W; x += 4) { c.fillStyle = 'rgba(0,0,0,.12)'; c.fillRect(x, 0, 1.5, H); }
      c.fillStyle = 'rgba(0,0,0,.18)'; c.fillRect(0, 0, W, 4); c.fillRect(0, H - 4, W, 4);
      c.fillStyle = 'rgba(255,255,255,.9)'; for (let x = 0; x < W; x += 8) { c.fillRect(x, 7, 4, 1.5); c.fillRect(x, H - 9, 4, 1.5); }
    })),
    organza: memo(() => canvasTex(64, 64, (c, W, H) => {
      c.clearRect(0, 0, W, H);
      c.fillStyle = 'rgba(255,255,255,.5)'; c.fillRect(0, 0, W, H);
      c.fillStyle = 'rgba(255,255,255,1)'; c.fillRect(0, 0, W, 3); c.fillRect(0, H - 3, W, 3);
      c.strokeStyle = 'rgba(255,255,255,.75)'; c.lineWidth = 1;
      for (let i = -H; i < W; i += 6) { c.beginPath(); c.moveTo(i, H); c.lineTo(i + H, 0); c.stroke(); }
    })),
    arrugas: memo(() => canvasTex(256, 256, (c, W, H) => {
      c.fillStyle = '#808080'; c.fillRect(0, 0, W, H);
      const R = rng(15);
      for (let i = 0; i < 160; i++) { const x = R() * W, y = R() * H, r = 6 + R() * 30, g = c.createRadialGradient(x, y, 0, x, y, r); g.addColorStop(0, R() < .5 ? 'rgba(255,255,255,.35)' : 'rgba(0,0,0,.35)'); g.addColorStop(1, 'rgba(128,128,128,0)'); c.fillStyle = g; c.fillRect(x - r, y - r, r * 2, r * 2); }
    }, { srgb: false })),
    monstera: memo(() => canvasTex(512, 512, (c, W, H) => {
      c.clearRect(0, 0, W, H);
      const hoja = new Path2D();
      hoja.moveTo(W * .5, H * .96);
      hoja.bezierCurveTo(W * .02, H * .9, W * -.04, H * .3, W * .32, H * .08);
      hoja.bezierCurveTo(W * .42, H * .02, W * .5, H * .05, W * .5, H * .1);
      hoja.bezierCurveTo(W * .5, H * .05, W * .58, H * .02, W * .68, H * .08);
      hoja.bezierCurveTo(W * 1.04, H * .3, W * .98, H * .9, W * .5, H * .96);
      c.fillStyle = '#e6e6e6'; c.fill(hoja);
      c.strokeStyle = 'rgba(255,255,255,.9)'; c.lineWidth = 7;
      c.beginPath(); c.moveTo(W * .5, H * .96); c.lineTo(W * .5, H * .1); c.stroke();
      c.lineWidth = 3; c.strokeStyle = 'rgba(255,255,255,.6)';
      for (let i = 0; i < 6; i++) for (const s of [-1, 1]) { const y = H * (.82 - i * .12); c.beginPath(); c.moveTo(W * .5, y); c.quadraticCurveTo(W * (.5 + s * .22), y - H * .06, W * (.5 + s * .48), y - H * .14); c.stroke(); }
      c.globalCompositeOperation = 'destination-out';
      for (let i = 0; i < 5; i++) for (const s of [-1, 1]) {
        const y = H * (.76 - i * .12), largo = .2 + (i % 2) * .08;
        c.beginPath(); c.moveTo(W * (.5 + s * .52), y - H * .16);
        c.lineTo(W * (.5 + s * (.52 - largo)), y - H * .07 + H * .012);
        c.lineTo(W * (.5 + s * (.52 - largo)), y - H * .07 - H * .006);
        c.lineTo(W * (.5 + s * .52), y - H * .21);
        c.closePath(); c.fill();
      }
      for (let i = 0; i < 4; i++) for (const s of [-1, 1]) { c.beginPath(); c.ellipse(W * (.5 + s * .1), H * (.7 - i * .14), W * .022, H * .035, s * .4, 0, TAU); c.fill(); }
      c.globalCompositeOperation = 'source-over';
    })),
    esparraguera: memo(() => canvasTex(256, 512, (c, W, H) => {
      c.clearRect(0, 0, W, H);
      c.strokeStyle = '#f0f0f0'; c.lineWidth = 3; c.beginPath(); c.moveTo(W / 2, H); c.lineTo(W / 2, 4); c.stroke();
      const R = rng(16);
      for (let y = H - 10; y > 6; y -= 9) {
        const t = 1 - y / H, largo = (1 - t) * W * .46 + 8;
        for (const s of [-1, 1]) {
          c.strokeStyle = `rgba(240,240,240,${.9 + R() * .1})`; c.lineWidth = 2.6; c.lineCap = 'round';
          const fx = W / 2 + s * largo, fy = y - largo * .3 + (R() - .5) * 4;
          c.beginPath(); c.moveTo(W / 2, y); c.lineTo(fx, fy); c.stroke();
          c.lineWidth = 1.8;
          for (let k = 1; k < 6; k++) { const px = W / 2 + s * largo * k / 6, py = y - largo * .3 * k / 6; for (const d of [-1, 1]) { c.beginPath(); c.moveTo(px, py); c.lineTo(px + s * 5, py + d * 8 - 4); c.stroke(); } }
        }
      }
    })),
  };
  const texCache = {};
  function papelRegaloTex(hex) {
    return texCache[`rg|${hex}`] ??= canvasTex(256, 256, (c, W, H) => {
      c.fillStyle = hex; c.fillRect(0, 0, W, H);
      c.fillStyle = 'rgba(255,255,255,.18)';
      for (let i = -W; i < W * 2; i += 40) { c.beginPath(); c.moveTo(i, 0); c.lineTo(i + 16, 0); c.lineTo(i + 16 - H, H); c.lineTo(i - H, H); c.fill(); }
      c.fillStyle = 'rgba(255,255,255,.4)';
      for (let x = 20; x < W; x += 40) for (let y = 20; y < H; y += 40) { c.beginPath(); c.arc(x, y, 3, 0, TAU); c.fill(); }
    }, { repeat: [1.5, 1.5] });
  }
  function alaTex(hex) {
    return texCache[`ala|${hex}`] ??= canvasTex(256, 256, (c, W, H) => {
      c.clearRect(0, 0, W, H);
      const ala = new Path2D();
      ala.moveTo(8, H * .55); ala.bezierCurveTo(W * .2, H * .02, W * .98, H * .02, W * .95, H * .4); ala.bezierCurveTo(W * .9, H * .55, W * .5, H * .6, 8, H * .58);
      ala.moveTo(8, H * .6); ala.bezierCurveTo(W * .5, H * .62, W * .78, H * .7, W * .7, H * .9); ala.bezierCurveTo(W * .55, H * 1.02, W * .2, H * .9, 8, H * .62);
      c.fillStyle = hex; c.fill(ala);
      c.save(); c.clip(ala);
      c.strokeStyle = 'rgba(30,20,15,.85)'; c.lineWidth = 14; c.stroke(ala);
      c.lineWidth = 3;
      for (let i = 0; i < 6; i++) { c.beginPath(); c.moveTo(10, H * .57); c.quadraticCurveTo(W * (.3 + i * .08), H * (.3 + i * .05), W * (.5 + i * .08), H * (.12 + i * .1)); c.stroke(); }
      c.fillStyle = '#fff';
      for (let i = 0; i < 14; i++) { c.beginPath(); c.arc(W * (.55 + .4 * Math.sin(i * .5)), H * (.08 + i * .06), 3.5, 0, TAU); c.fill(); }
      c.restore();
    });
  }

  /* ================= Materiales ================= */
  const MAT = {
    petalo: new THREE.MeshPhysicalMaterial({ vertexColors: true, map: TEX.petalo(), side: THREE.DoubleSide, roughness: .5, sheen: .45, sheenRoughness: .5, sheenColor: new THREE.Color('#fff4f4') }),
    petaloSatin: new THREE.MeshPhysicalMaterial({ vertexColors: true, map: TEX.petalo(), side: THREE.DoubleSide, roughness: .38, sheen: .35, sheenRoughness: .4, clearcoat: .15, clearcoatRoughness: .5 }),
    hoja: new THREE.MeshStandardMaterial({ vertexColors: true, map: TEX.hoja(), side: THREE.DoubleSide, roughness: .45 }),
    hojaMate: new THREE.MeshStandardMaterial({ vertexColors: true, map: TEX.hoja(), side: THREE.DoubleSide, roughness: .78 }),
    mate: new THREE.MeshStandardMaterial({ vertexColors: true, side: THREE.DoubleSide, roughness: .85 }),
    brillo: new THREE.MeshPhysicalMaterial({ vertexColors: true, roughness: .3, clearcoat: .4 }),
    tallo: new THREE.MeshStandardMaterial({ color: '#4b7837', roughness: .5 }),
    rama: new THREE.MeshStandardMaterial({ color: '#6a6a4c', roughness: .8 }),
    disco: new THREE.MeshStandardMaterial({ map: TEX.semillas(), bumpMap: TEX.semillas(), bumpScale: 3, roughness: .95 }),
    flosculos: new THREE.MeshStandardMaterial({ vertexColors: true, map: TEX.flosculos(), bumpMap: TEX.flosculos(), bumpScale: 2, roughness: .9 }),
    musgo: new THREE.MeshStandardMaterial({ map: TEX.musgo(), roughness: 1 }),
    agua: new THREE.MeshPhysicalMaterial({ color: '#d4eff0', transparent: true, opacity: .18, roughness: .05, depthWrite: false }),
    monstera: new THREE.MeshStandardMaterial({ vertexColors: true, map: TEX.monstera(), alphaTest: .5, alphaToCoverage: true, side: THREE.DoubleSide, roughness: .42 }),
    esparraguera: new THREE.MeshStandardMaterial({ vertexColors: true, map: TEX.esparraguera(), alphaTest: .4, alphaToCoverage: true, side: THREE.DoubleSide, roughness: .6 }),
    perla: new THREE.MeshPhysicalMaterial({ color: '#f6f0e6', roughness: .18, clearcoat: 1, clearcoatRoughness: .1, iridescence: .7, iridescenceIOR: 1.6, sheen: .4 }),
    alambre: new THREE.MeshStandardMaterial({ color: '#c9b78f', metalness: .8, roughness: .35 }),
    acrilico: new THREE.MeshPhysicalMaterial({ color: '#ffffff', transparent: true, opacity: .45, roughness: .05, clearcoat: 1, depthWrite: false }),
  };

  /* ================= Pétalos y hojas ================= */
  const PROF = {
    round: v => Math.pow(Math.sin(Math.PI * (0.05 + 0.95 * Math.pow(v, 1.3))), 0.55),
    point: v => Math.pow(Math.sin(Math.PI * Math.pow(v, 0.85)), 0.9) * (1 - 0.1 * v),
    strap: v => Math.pow(Math.sin(Math.PI * (0.04 + 0.96 * v)), 0.3),
    egg: v => Math.pow(Math.sin(Math.PI * (0.06 + 0.94 * Math.pow(v, 1.15))), 0.5),
    fan: v => (0.16 + 0.84 * Math.pow(v, .5)) * (v > .92 ? 1 - (v - .92) * 4 : 1),
    lanza: v => Math.pow(Math.sin(Math.PI * Math.pow(v, 0.7)), 1.1),
  };
  /* Pétalo procedural: plano que se curva (cup), se dobla (bend), se enrolla en la punta (curl), con bordes vueltos (edge),
     ondulado (ruffle), dentado (serra) y con muesca (notch). Colores por vértice. */
  function petalo({ w, h, cup = .4, bend = 0, curl = 0, edge = 0, ruffle = 0, rf = 7, serra = 0, notch = 0, twist = 0,
    prof = PROF.round, segW = 6, segH = 10, shade = .6, color, tint, seed = 1 }) {
    const g = new THREE.PlaneGeometry(1, 1, segW, segH);
    const p = g.attributes.position, uv = g.attributes.uv, n = p.count, col = new Float32Array(n * 3);
    const base = color ? C(color) : null, R = rng(seed), ph = R() * TAU, ph2 = R() * TAU;
    for (let i = 0; i < n; i++) {
      const u = p.getX(i) * 2, v0 = p.getY(i) + .5;
      let v = v0;
      if (notch) v *= 1 - notch * Math.exp(-Math.pow(u / .28, 2)) * smoothstep(.7, 1, v0);
      if (serra) v *= 1 - serra * smoothstep(.72, 1, v0) * (.5 + .5 * Math.sin(u * 13 + ph2));
      const wv = prof(v);
      let x = u * wv * w * .5;
      let z = -cup * u * u * wv * w * .5 + bend * v * v * h
        + curl * Math.pow(Math.max(0, v - .45) / .55, 2) * h * .45
        + edge * Math.pow(Math.abs(u), 3) * v * v * h * .3
        + ruffle * Math.sin(u * rf + ph + v * 4) * Math.pow(v, 2) * h * .1 * (.3 + Math.abs(u));
      if (twist) { const a = twist * v, ca = Math.cos(a), sa = Math.sin(a); [x, z] = [x * ca - z * sa, x * sa + z * ca]; }
      p.setXYZ(i, x, v * h, z);
      uv.setXY(i, (u + 1) / 2, v);
      const s = shade + (1 - shade) * Math.pow(v, .7);
      const [r, gg, b] = tint ? tint(u, v) : rgbArr(base);
      col[i * 3] = r * s; col[i * 3 + 1] = gg * s; col[i * 3 + 2] = b * s;
    }
    g.setAttribute('color', new THREE.BufferAttribute(col, 3));
    g.computeVertexNormals();
    return g;
  }
  const leafTint = (dark, light) => { const a = C(dark), b = C(light); return (u, v) => rgbArr(a.clone().lerp(b, Math.pow(1 - Math.abs(u), 6) * .7 + v * .2)); };
  const VERDE = { oscuro: '#24552a', claro: '#5d9a49', tallo: '#4b7837' };

  const GEO = {
    hojaLanza: memo(() => petalo({ w: .085, h: .3, cup: .45, bend: -.16, prof: PROF.lanza, shade: .75, segW: 4, segH: 10, tint: leafTint(VERDE.oscuro, VERDE.claro) })),
    hojaAncha: memo(() => petalo({ w: .2, h: .26, cup: .35, bend: -.12, curl: .1, serra: .05, prof: PROF.egg, shade: .7, segW: 6, segH: 9, tint: leafTint('#2a5a2c', '#5e9446') })),
    hojaCinta: memo(() => petalo({ w: .13, h: .6, cup: .7, bend: -.3, curl: .3, prof: PROF.strap, shade: .7, segW: 5, segH: 12, tint: leafTint('#3c6e3a', '#7fae6a') })),
    hojaRosa: memo(() => {
      const partes = [], fol = petalo({ w: .075, h: .11, cup: .3, bend: -.05, serra: .08, prof: PROF.egg, shade: .7, segW: 4, segH: 7, tint: leafTint('#1f4a24', '#4b8a3e') });
      partes.push({ geo: paint(new THREE.CylinderGeometry(.004, .005, .2, 5).translate(0, .1, 0), '#3d6b2f') });
      partes.push({ geo: fol, m: M(0, .19, 0, 0, 0, 0, 1.15) });
      for (const [y, s] of [[.12, .95], [.05, .8]]) for (const l of [-1, 1]) partes.push({ geo: fol, m: M(0, y, 0, 0, 0, l * 1.1, s) });
      return bake(partes);
    }),
  };

  /* ================= Flores ================= */
  const hashId = id => (Number(id) * 2654435761) >>> 0;

  function buildRosa(def) {
    const R = rng(hashId(def.id) + 7), base = C(def.color), L = luz(base);
    const oscuro = tono(base, { l: .58, s: 1.08 }), claro = tono(base, { l: L > .62 ? 1.05 : 1.2, s: .9 });
    const borde = L > .55 ? claro : tono(base, { l: .8 });
    const tint = k => (u, v) => {
      const c = oscuro.clone().lerp(base, clamp(Math.pow(v, .55) * (.55 + k * .45)));
      c.lerp(borde, smoothstep(.55, 1, Math.abs(u)) * smoothstep(.45, 1, v) * .55);
      return rgbArr(c);
    };
    const capas = [
      { n: 3, w: .1, h: .15, r: .004, t: -.16, cup: 1.7, bend: -.25, curl: 0, edge: 0, y: .05, k: 0 },
      { n: 3, w: .14, h: .16, r: .012, t: -.06, cup: 1.5, bend: -.15, curl: .05, edge: .05, y: .045, k: .15 },
      { n: 4, w: .18, h: .17, r: .024, t: .06, cup: 1.25, bend: -.05, curl: .15, edge: .2, y: .035, k: .3 },
      { n: 5, w: .22, h: .18, r: .036, t: .2, cup: 1.0, bend: 0, curl: .3, edge: .35, y: .024, k: .5 },
      { n: 5, w: .26, h: .19, r: .048, t: .38, cup: .82, bend: .04, curl: .45, edge: .5, y: .014, k: .7 },
      { n: 5, w: .29, h: .19, r: .058, t: .6, cup: .66, bend: .08, curl: .6, edge: .6, y: .004, k: .85 },
      { n: 4, w: .3, h: .18, r: .064, t: .85, cup: .55, bend: .12, curl: .7, edge: .65, y: -.006, k: 1 },
    ];
    const pet = [], grn = [];
    let a0 = 0;
    capas.forEach((l, li) => {
      for (let k = 0; k < l.n; k++) {
        const geo = petalo({ w: l.w * (.95 + R() * .1), h: l.h * (.96 + R() * .08), cup: l.cup, bend: l.bend, curl: l.curl, edge: l.edge, ruffle: .06, rf: 5, prof: PROF.round, shade: .45 + l.k * .2, tint: tint(l.k), segW: 8, segH: 12, seed: li * 31 + k + 3 });
        pet.push({ geo, m: mul(RY(a0 + k * TAU / l.n + (R() - .5) * .25), M(0, l.y, l.r, l.t + (R() - .5) * .08)) });
      }
      a0 += GOLD;
    });
    const sep = petalo({ w: .06, h: .16, cup: .2, bend: .1, curl: -.25, prof: PROF.point, shade: .7, color: '#3d6b2f', segW: 3, segH: 6 });
    for (let k = 0; k < 5; k++) grn.push({ geo: sep, m: mul(RY(k * TAU / 5 + .3), M(0, -.012, .035, 2.2 + (R() - .5) * .3)) });
    grn.push({ geo: paint(new THREE.SphereGeometry(.058, 16, 10), '#4b7a36'), m: M(0, -.03, 0, 0, 0, 0, 1, .85, 1) });
    return [{ geo: bake(pet), mat: MAT.petalo }, { geo: bake(grn), mat: MAT.hoja }];
  }

  function buildClavel(def) {
    const R = rng(hashId(def.id) + 3), base = C(def.color), L = luz(base);
    const borde = tono(base, { l: L > .6 ? 1.04 : 1.22, s: .85 }), fondo = tono(base, { l: .7 });
    const tint = (u, v) => rgbArr(fondo.clone().lerp(base, smoothstep(0, .5, v)).lerp(borde, smoothstep(.75, 1, v) * .6));
    const capas = [
      { n: 8, t: .2, r: .008, y: .07, s: .75 }, { n: 12, t: .62, r: .02, y: .055, s: .9 },
      { n: 16, t: 1.02, r: .03, y: .035, s: 1 }, { n: 13, t: 1.38, r: .036, y: .02, s: 1.02 },
    ];
    const pet = [], grn = [];
    capas.forEach((l, li) => {
      for (let k = 0; k < l.n; k++) {
        const geo = petalo({ w: .17 * l.s, h: .13 * l.s, cup: .35, bend: .05, ruffle: 1.1, rf: 15, serra: .12, prof: PROF.fan, shade: .55, tint, segW: 10, segH: 7, seed: li * 41 + k + 1 });
        pet.push({ geo, m: mul(RY(k * TAU / l.n + li * .7 + (R() - .5) * .3), M(0, l.y, l.r, l.t + (R() - .5) * .2)) });
      }
    });
    grn.push({ geo: paint(new THREE.CylinderGeometry(.034, .045, .16, 16), '#5b8a46'), m: M(0, -.07, 0) });
    const punta = petalo({ w: .03, h: .05, cup: .4, prof: PROF.point, shade: .8, color: '#5b8a46', segW: 2, segH: 4 });
    for (let k = 0; k < 5; k++) grn.push({ geo: punta, m: mul(RY(k * TAU / 5), M(0, .005, .03, .2)) });
    return [{ geo: bake(pet), mat: MAT.petalo }, { geo: bake(grn), mat: MAT.hoja }];
  }

  function buildGirasol(def) {
    const pet = [], grn = [], R = rng(hashId(def.id) + 5);
    const c1 = C(def.color), raiz = tono(c1, { l: .72, h: -.02 }), punta = tono(c1, { l: 1.08 });
    const tint = (u, v) => rgbArr(raiz.clone().lerp(c1, smoothstep(0, .35, v)).lerp(punta, smoothstep(.7, 1, v) * .5));
    for (let row = 0; row < 2; row++) {
      for (let k = 0; k < 21; k++) {
        const geo = petalo({ w: row ? .095 : .1, h: row ? .25 : .28, cup: .38, bend: -.04, curl: .14, twist: (R() - .5) * .5, prof: PROF.point, shade: .65, tint, segW: 4, segH: 8, seed: row * 50 + k + 2 });
        pet.push({ geo, m: mul(RY((k + row * .5) * TAU / 21), M(0, row ? .016 : 0, row ? .145 : .155, (row ? 1.26 : 1.45) + (R() - .5) * .16)) });
      }
    }
    const br = petalo({ w: .07, h: .12, cup: .3, curl: .2, prof: PROF.point, shade: .75, color: '#47702f', segW: 3, segH: 5 });
    for (let k = 0; k < 18; k++) grn.push({ geo: br, m: mul(RY(k * TAU / 18 + .1), M(0, -.03, .13, 1.85)) });
    grn.push({ geo: paint(new THREE.SphereGeometry(.17, 28, 10, 0, TAU, Math.PI / 2, Math.PI / 2), '#3f6a2b'), m: M(0, .01, 0, 0, 0, 0, 1, .45, 1) });
    const d = new THREE.SphereGeometry(.165, 56, 12, 0, TAU, 0, Math.PI / 2);
    const dp = d.attributes.position, uv = d.attributes.uv;
    for (let i = 0; i < dp.count; i++) uv.setXY(i, dp.getX(i) / .33 + .5, dp.getZ(i) / .33 + .5);
    d.scale(1, .3, 1); d.translate(0, .012, 0);
    return [{ geo: bake(pet), mat: MAT.petalo }, { geo: bake(grn), mat: MAT.hoja }, { geo: bake([{ geo: d }]), mat: MAT.disco }];
  }

  function florLirio(color, seed, pet, st, m0, esc = 1) {
    const base = C(color), blanco = luz(base) > .85, verde = C('#c9dc8a');
    const tint = (u, v) => {
      const c = base.clone();
      if (!blanco) c.lerp(C('#ffffff'), smoothstep(.6, 1, Math.abs(u)) * .25);
      c.lerp(verde, smoothstep(.3, 0, v) * .75);
      if (Math.abs(u) < .18 && v < .65) c.lerp(blanco ? verde : tono(base, { l: .8 }), .25);
      return rgbArr(c);
    };
    const ext = petalo({ w: .14 * esc, h: .4 * esc, cup: .45, bend: .3, curl: .95, edge: .2, ruffle: .2, prof: PROF.point, shade: .85, tint, segH: 14, seed });
    const inn = petalo({ w: .18 * esc, h: .38 * esc, cup: .5, bend: .25, curl: .85, edge: .3, ruffle: .3, prof: PROF.point, shade: .85, tint, segH: 14, seed: seed + 1 });
    for (let k = 0; k < 3; k++) pet.push({ geo: ext, m: mul(m0.clone(), RY(k * TAU / 3), M(0, 0, .025, .45)) });
    for (let k = 0; k < 3; k++) pet.push({ geo: inn, m: mul(m0.clone(), RY(k * TAU / 3 + TAU / 6), M(0, .01, .02, .38)) });
    const fil = paint(new THREE.CylinderGeometry(.004, .005, .25 * esc, 5).translate(0, .125 * esc, 0), '#e6efd0');
    const anth = paint(new THREE.CapsuleGeometry(.009, .03, 3, 6), '#8a3b12');
    for (let k = 0; k < 6; k++) {
      const b = mul(m0.clone(), RY(k * TAU / 6 + .2), M(0, .02, 0, .32));
      st.push({ geo: fil, m: b.clone() });
      st.push({ geo: anth, m: mul(b.clone(), M(0, .25 * esc, 0, 0, 0, Math.PI / 2)) });
    }
    st.push({ geo: paint(new THREE.CylinderGeometry(.006, .008, .3 * esc, 6).translate(0, .15 * esc, 0), '#d8e8b8'), m: mul(m0.clone(), M(0, .02, 0, .06)) });
    st.push({ geo: paint(new THREE.SphereGeometry(.018, 8, 6), '#9bb85a'), m: mul(m0.clone(), M(0, .31 * esc, .02)) });
  }
  function capullo(color, len = .22, r = .035) {
    const pts = []; for (let i = 0; i <= 14; i++) { const t = i / 14; pts.push(V2(Math.max(.002, Math.sin(Math.PI * Math.pow(t, .7)) * r * (1 - t * .3)), t * len)); }
    const g = new THREE.LatheGeometry(pts, 12), p = g.attributes.position, col = new Float32Array(p.count * 3);
    const a = C('#9bbf6a'), b = C(color);
    for (let i = 0; i < p.count; i++) { const c = a.clone().lerp(b, smoothstep(.1, .9, p.getY(i) / len) * .8); col.set(rgbArr(c), i * 3); }
    g.setAttribute('color', new THREE.BufferAttribute(col, 3));
    return g;
  }
  function buildLirio(def) {
    const pet = [], st = [], R = rng(hashId(def.id) + 9);
    florLirio(def.color, 5, pet, st, M(0, 0, 0, .18, 0, 0));
    const ped = new THREE.QuadraticBezierCurve3(V3(0, -.12, 0), V3(.08, -.08, .02), V3(.2, -.02, .06));
    st.push({ geo: paint(new THREE.TubeGeometry(ped, 8, .008, 5), '#5f8f3e') });
    florLirio(def.color, 9, pet, st, Mq(V3(.2, -.02, .06), basisQuat(V3(.8, .5, .3))), .85);
    const ped2 = new THREE.QuadraticBezierCurve3(V3(0, -.16, 0), V3(-.05, -.08, -.03), V3(-.13, .02, -.07));
    st.push({ geo: paint(new THREE.TubeGeometry(ped2, 8, .007, 5), '#5f8f3e') });
    st.push({ geo: capullo(def.color, .24, .036), m: Mq(V3(-.13, .02, -.07), basisQuat(V3(-.5, 1, -.3))) });
    if (R() < .5) st.push({ geo: capullo(def.color, .16, .028), m: Mq(V3(-.02, -.18, .05), basisQuat(V3(.2, 1, .6))) });
    return [{ geo: bake(pet), mat: MAT.petaloSatin }, { geo: bake(st), mat: MAT.mate }];
  }

  function buildOrquidea(def) {
    const base = C(def.color), labio = tono(base, { l: .62, s: 1.15 }), centro = tono(base, { l: 1.35, s: .6 });
    const tintP = (u, v) => rgbArr(centro.clone().lerp(base, smoothstep(.0, .35, v)).lerp(tono(base, { l: 1.12 }), smoothstep(.75, 1, Math.abs(u)) * .3));
    const sepalo = petalo({ w: .085, h: .17, cup: .25, bend: .04, prof: PROF.egg, shade: .85, tint: tintP, segW: 5, segH: 8, seed: 2 });
    const petal = petalo({ w: .19, h: .16, cup: .2, bend: .05, prof: PROF.round, shade: .85, tint: tintP, segW: 7, segH: 8, seed: 3 });
    const lip = petalo({ w: .08, h: .1, cup: .9, bend: .2, curl: .2, prof: PROF.fan, shade: .7, tint: (u, v) => rgbArr(C('#f2c94c').lerp(labio, smoothstep(.15, .5, v))), segW: 5, segH: 6, seed: 4 });
    const flor = [];
    flor.push({ geo: sepalo, m: M(0, 0, 0, 0, 0, 0) });
    for (const s of [-1, 1]) flor.push({ geo: sepalo, m: M(0, 0, -.002, 0, 0, s * 2.35) });
    for (const s of [-1, 1]) flor.push({ geo: petal, m: M(0, 0, .004, 0, 0, s * 1.22) });
    flor.push({ geo: lip, m: M(0, -.01, .02, -.35, 0, Math.PI) });
    flor.push({ geo: paint(new THREE.CapsuleGeometry(.012, .03, 3, 6), '#fbf3ff'), m: M(0, .015, .025, -.4, 0, 0) });
    const florGeo = bake(flor);

    const spike = new THREE.CatmullRomCurve3([V3(0, 0, 0), V3(0, .2, .03), V3(.02, .38, .16), V3(.03, .46, .36), V3(.02, .44, .56), V3(0, .38, .7)]);
    const st = [{ geo: paint(new THREE.TubeGeometry(spike, 40, .008, 6), '#5d6b3c') }];
    const pet = [];
    [[.36, 1], [.5, .96], [.62, .9], [.73, .82], [.83, .72]].forEach(([t, s], i) => {
      const p = spike.getPointAt(t), tan = spike.getTangentAt(t);
      const lado = V3(i % 2 ? -1 : 1, 0, 0);
      const pos = p.clone().addScaledVector(lado, .05).add(V3(0, -.03, .02));
      st.push({ geo: paint(new THREE.TubeGeometry(new THREE.LineCurve3(p, pos), 2, .004, 4), '#6b7a45') });
      const cara = V3(lado.x * .35, -.25, 1).normalize().addScaledVector(tan, -.2).normalize();
      pet.push({ geo: florGeo, m: Mq(pos, faceQuat(cara, UP), s) });
    });
    for (const [t, r] of [[.92, .022], [.97, .017], [1, .012]]) st.push({ geo: paint(new THREE.SphereGeometry(r, 10, 8), tono(base, { l: .9 }).lerp(C('#9bbf6a'), .4)), m: M(...spike.getPointAt(t).toArray(), 0, 0, 0, 1, .8, 1.25) });
    return [{ geo: bake(pet), mat: MAT.petaloSatin }, { geo: bake(st), mat: MAT.mate }];
  }

  function buildAstromelia(def) {
    const base = C(def.color), R = rng(hashId(def.id) + 13), amarillo = C('#f2c94c'), raya = C('#4a1f1a');
    const tintE = (u, v) => rgbArr(base.clone().lerp(C('#ffffff'), smoothstep(.2, 0, v) * .4));
    const tintI = (u, v) => {
      const c = base.clone().lerp(C('#ffffff'), smoothstep(.2, 0, v) * .4);
      if (v > .18 && v < .62 && Math.abs(u) < .7) c.lerp(amarillo, .7 * smoothstep(.7, .2, Math.abs(u)));
      if (v > .2 && v < .6 && Math.abs(Math.sin(u * 9)) > .88) c.lerp(raya, .75);
      return rgbArr(c);
    };
    const ext = petalo({ w: .09, h: .13, cup: .55, bend: .08, curl: .2, prof: PROF.egg, shade: .8, tint: tintE, segW: 6, segH: 8, seed: 1 });
    const inn = petalo({ w: .065, h: .12, cup: .6, bend: .1, curl: .15, prof: PROF.point, shade: .8, tint: tintI, segW: 10, segH: 9, seed: 2 });
    const pet = [], st = [];
    const fl = (m0) => {
      for (let k = 0; k < 3; k++) pet.push({ geo: ext, m: mul(m0.clone(), RY(k * TAU / 3), M(0, 0, .012, .55)) });
      for (let k = 0; k < 3; k++) pet.push({ geo: inn, m: mul(m0.clone(), RY(k * TAU / 3 + TAU / 6), M(0, .004, .01, .42)) });
      for (let k = 0; k < 6; k++) st.push({ geo: paint(new THREE.CylinderGeometry(.002, .002, .09, 4).translate(0, .045, 0), '#e9d9c8'), m: mul(m0.clone(), RY(k * TAU / 6), M(0, 0, 0, .18)) });
    };
    const n = 4;
    for (let i = 0; i < n; i++) {
      const a = i * TAU / n + R() * .4, fin = V3(Math.cos(a) * .12, .08 + R() * .06, Math.sin(a) * .12);
      st.push({ geo: paint(new THREE.TubeGeometry(new THREE.QuadraticBezierCurve3(V3(0, -.04, 0), V3(fin.x * .3, fin.y * .9, fin.z * .3), fin), 8, .005, 4), '#5f8f3e') });
      fl(Mq(fin, basisQuat(fin.clone().setY(0).normalize().multiplyScalar(.7).add(V3(0, 1, 0)))));
    }
    st.push({ geo: capullo(def.color, .1, .022), m: Mq(V3(0, .04, 0), basisQuat(V3(.2, 1, .1))) });
    return [{ geo: bake(pet), mat: MAT.petaloSatin }, { geo: bake(st), mat: MAT.mate }];
  }

  function buildTulipan(def) {
    const base = C(def.color), raiz = tono(base, { l: 1.15, s: .7 }).lerp(C('#e8e2a0'), .3), borde = tono(base, { l: 1.1 });
    const tint = k => (u, v) => rgbArr(raiz.clone().lerp(base.clone().multiplyScalar(k), smoothstep(0, .3, v)).lerp(borde, smoothstep(.7, 1, Math.abs(u)) * smoothstep(.5, 1, v) * .4));
    const pet = [], grn = [];
    const outer = petalo({ w: .2, h: .3, cup: 1.08, bend: -.12, curl: -.03, edge: .06, prof: PROF.egg, shade: .55, tint: tint(1), segW: 8, segH: 12, seed: 1 });
    const inner = petalo({ w: .19, h: .285, cup: 1.12, bend: -.14, prof: PROF.egg, shade: .45, tint: tint(.88), segW: 8, segH: 12, seed: 2 });
    for (let k = 0; k < 3; k++) pet.push({ geo: outer, m: mul(RY(k * TAU / 3), M(0, 0, .04, .17)) });
    for (let k = 0; k < 3; k++) pet.push({ geo: inner, m: mul(RY(k * TAU / 3 + TAU / 6), M(0, .01, .025, .08)) });
    grn.push({ geo: paint(new THREE.SphereGeometry(.05, 12, 8), '#4b7a36'), m: M(0, 0, 0, 0, 0, 0, 1, .7, 1) });
    grn.push({ geo: paint(new THREE.CylinderGeometry(.012, .016, .14, 8).translate(0, .07, 0), '#c9d97a') });
    for (let k = 0; k < 6; k++) grn.push({ geo: paint(new THREE.CapsuleGeometry(.006, .03, 2, 5), '#2c241c'), m: mul(RY(k * TAU / 6), M(0, .09, .025, .25)) });
    return [{ geo: bake(pet), mat: MAT.petaloSatin }, { geo: bake(grn), mat: MAT.mate }];
  }

  function buildMargarita(def) {
    const pet = [], c = [], R = rng(hashId(def.id) + 41), hsl = {};
    C(def.color).getHSL(hsl);
    for (let row = 0; row < 2; row++) {
      for (let k = 0; k < (row ? 16 : 20); k++) {
        const g = petalo({ w: .048, h: row ? .14 : .165, cup: .3, bend: -.03, curl: .06, notch: .12, prof: PROF.strap, shade: .8, color: def.color, segW: 4, segH: 7, seed: row * 30 + k });
        pet.push({ geo: g, m: mul(RY((k + row * .5) * TAU / (row ? 16 : 20) + (R() - .5) * .08), M(0, .005 + row * .006, .05, (row ? 1.2 : 1.38) + (R() - .5) * .2)) });
      }
    }
    const disco = new THREE.SphereGeometry(.06, 28, 10, 0, TAU, 0, Math.PI / 2);
    const dp = disco.attributes.position, uv = disco.attributes.uv;
    for (let i = 0; i < dp.count; i++) uv.setXY(i, dp.getX(i) / .12 + .5, dp.getZ(i) / .12 + .5);
    c.push({ geo: paint(disco, hsl.l > .85 ? '#efb21f' : '#6a4718'), m: M(0, 0, 0, 0, 0, 0, 1, .55, 1) });
    const verde = [{ geo: paint(new THREE.SphereGeometry(.05, 14, 6, 0, TAU, Math.PI / 2, Math.PI / 2), '#4b7a36'), m: M(0, .005, 0, 0, 0, 0, 1, .6, 1) }];
    return [{ geo: bake(pet), mat: MAT.petalo }, { geo: bake(c), mat: MAT.flosculos }, { geo: bake(verde), mat: MAT.hoja }];
  }

  function buildGerbera(def) {
    const pet = [], c = [], grn = [], R = rng(hashId(def.id) + 43), base = C(def.color);
    const tint = k => (u, v) => rgbArr(tono(base, { l: .8 + k * .1 }).lerp(base, smoothstep(0, .3, v)));
    for (let k = 0; k < 24; k++) pet.push({ geo: petalo({ w: .06, h: .2, cup: .35, bend: -.03, curl: .05, notch: .18, prof: PROF.strap, shade: .75, tint: tint(1), segW: 4, segH: 8, seed: k + 1 }), m: mul(RY(k * TAU / 24 + (R() - .5) * .06), M(0, 0, .07, 1.42 + (R() - .5) * .12)) });
    for (let k = 0; k < 22; k++) pet.push({ geo: petalo({ w: .05, h: .165, cup: .4, bend: -.02, notch: .15, prof: PROF.strap, shade: .7, tint: tint(.4), segW: 4, segH: 7, seed: 60 + k }), m: mul(RY((k + .5) * TAU / 22), M(0, .01, .062, 1.28 + (R() - .5) * .14)) });
    const fleco = petalo({ w: .014, h: .05, cup: .2, prof: PROF.strap, shade: .9, color: tono(base, { l: 1.2, s: .7 }).lerp(C('#f1d36b'), .5), segW: 2, segH: 3 });
    for (let k = 0; k < 34; k++) pet.push({ geo: fleco, m: mul(RY(k * TAU / 34), M(0, .012, .052, .85)) });
    const disco = new THREE.SphereGeometry(.058, 28, 10, 0, TAU, 0, Math.PI / 2);
    const dp = disco.attributes.position, uv = disco.attributes.uv;
    for (let i = 0; i < dp.count; i++) uv.setXY(i, dp.getX(i) / .116 + .5, dp.getZ(i) / .116 + .5);
    c.push({ geo: paint(disco, '#3a3212'), m: M(0, .006, 0, 0, 0, 0, 1, .4, 1) });
    const polen = paint(new THREE.SphereGeometry(.006, 6, 4), '#e7c34a');
    for (let k = 0; k < 40; k++) { const a = k * GOLD, r = .045 + (k % 3) * .006; c.push({ geo: polen, m: M(Math.cos(a) * r, .018, Math.sin(a) * r) }); }
    const br = petalo({ w: .04, h: .09, cup: .3, prof: PROF.point, shade: .75, color: '#4f7a36', segW: 3, segH: 4 });
    for (let k = 0; k < 16; k++) grn.push({ geo: br, m: mul(RY(k * TAU / 16), M(0, -.02, .05, 1.9)) });
    return [{ geo: bake(pet), mat: MAT.petalo }, { geo: bake(c), mat: MAT.flosculos }, { geo: bake(grn), mat: MAT.hoja }];
  }

  function buildCrisantemo(def) {
    const base = C(def.color), dentro = tono(base, { l: .72 }).lerp(C('#8fae4a'), .25), R = rng(hashId(def.id) + 47);
    const pet = [], N = 230, centro = V3(0, .12, 0);
    for (let i = 0; i < N; i++) {
      const t = (i + .5) / N, y = 1 - t * 1.4, r = Math.sqrt(Math.max(0, 1 - y * y)), ph = i * GOLD;
      const dir = V3(r * Math.cos(ph), y, r * Math.sin(ph));
      const prof = clamp(1 - t * .5);
      const g = petalo({ w: .062, h: .062, cup: 1.2, bend: -.32, curl: -.08, prof: PROF.round, shade: .68, segW: 5, segH: 6, tint: (u, v) => rgbArr(dentro.clone().lerp(base, smoothstep(0, .6, v) * (.75 + prof * .25))), seed: i + 1 });
      pet.push({ geo: g, m: Mq(centro.clone().addScaledVector(dir, .085), basisQuat(dir, UP), .9 + R() * .2) });
    }
    const nucleo = [{ geo: paint(new THREE.SphereGeometry(.1, 18, 12), tono(base, { l: .6 })), m: Mq(centro, new THREE.Quaternion()) }];
    const br = petalo({ w: .05, h: .08, cup: .3, prof: PROF.point, shade: .75, color: '#4f7a36', segW: 3, segH: 4 });
    for (let k = 0; k < 10; k++) nucleo.push({ geo: br, m: mul(RY(k * TAU / 10), M(0, .02, .03, 1.9)) });
    return [{ geo: bake(pet), mat: MAT.petalo }, { geo: bake(nucleo), mat: MAT.mate }];
  }

  function buildHortensia(def) {
    const R = rng(hashId(def.id) + 53), base = C(def.color), fl = [], hojas = [];
    const petal = petalo({ w: .05, h: .045, cup: .3, bend: .05, prof: PROF.round, shade: .75, color: '#ffffff', segW: 3, segH: 4 });
    const ojo = new THREE.SphereGeometry(.006, 6, 4);
    for (let i = 0; i < 110; i++) {
      const t = (i + .5) / 110, y = 1 - t * 1.32, r = Math.sqrt(Math.max(0, 1 - y * y)), ph = i * GOLD;
      const dir = V3(r * Math.cos(ph), y, r * Math.sin(ph));
      const pos = dir.clone().multiplyScalar(.2).add(V3(0, .06, 0));
      const col = base.clone().lerp(C('#ffffff'), R() * .35); const hh = {}; col.getHSL(hh); col.setHSL((hh.h + (R() - .5) * .05 + 1) % 1, hh.s, hh.l);
      const q = basisQuat(dir, UP), rot = R() * TAU;
      for (let k = 0; k < 4; k++) fl.push({ geo: paint(petal.clone(), col), m: mul(Mq(pos, q, .9 + R() * .25), RY(rot + k * TAU / 4), M(0, 0, .004, 1.3)) });
      fl.push({ geo: paint(ojo.clone(), tono(col, { l: .7 })), m: Mq(pos.clone().addScaledVector(dir, .006), q) });
    }
    hojas.push({ geo: paint(new THREE.SphereGeometry(.17, 18, 12), tono(base, { l: .55 })), m: M(0, .06, 0, 0, 0, 0, 1, .9, 1) });
    for (let k = 0; k < 3; k++) hojas.push({ geo: GEO.hojaAncha(), m: mul(RY(k * TAU / 3 + .4), M(0, -.04, .05, 1.75, 0, 0, 1.15)) });
    return [{ geo: bake(fl), mat: MAT.petalo }, { geo: bake(hojas), mat: MAT.hoja }];
  }

  function buildPaniculata(def) {
    const R = rng(hashId(def.id) + 17), tw = [], fl = [], bola = new THREE.IcosahedronGeometry(1, 1), base = C(def.color);
    const rama = (a, b, r) => tw.push({ geo: paint(new THREE.TubeGeometry(new THREE.QuadraticBezierCurve3(a, a.clone().lerp(b, .5).add(V3(0, .02, 0)), b), 5, r, 4), '#7c9a5b') });
    for (let b = 0; b < 6; b++) {
      const a = b * GOLD, el = .2 + R() * .8;
      const p1 = V3(Math.sin(el) * Math.cos(a) * .12, .08 + Math.cos(el) * .1, Math.sin(el) * Math.sin(a) * .12);
      rama(V3(0, 0, 0), p1, .004);
      for (let s = 0; s < 3; s++) {
        const a2 = a + (s - 1) * .7, p2 = p1.clone().add(V3(Math.cos(a2) * .09, .06 + R() * .07, Math.sin(a2) * .09));
        rama(p1, p2, .0028);
        for (let k = 0; k < 9; k++) {
          const p = p2.clone().add(V3(R() - .5, R() - .2, R() - .5).normalize().multiplyScalar(.012 + R() * .04));
          fl.push({ geo: paint(bola.clone(), base.clone().lerp(C('#ece6d8'), R() * .5)), m: M(p.x, p.y, p.z, 0, 0, 0, .011 + R() * .008) });
        }
      }
    }
    return [{ geo: bake(tw), mat: MAT.hoja }, { geo: bake(fl), mat: MAT.mate }];
  }

  /* ================= Follajes ================= */
  function buildEucalipto(def) {
    const R = rng(hashId(def.id) + 29), twig = [], leaves = [];
    const claro = C(def.color), oscuro = tono(claro, { l: .78 }), azul = claro.clone().lerp(C('#a9c3c6'), .3);
    const curve = new THREE.CatmullRomCurve3([V3(0, 0, 0), V3(.03, .28, .02), V3(-.02, .56, -.01), V3(.03, .84, .025)]);
    twig.push({ geo: paint(new THREE.TubeGeometry(curve, 24, .008, 5), '#7a5a52') });
    const disc = new THREE.CircleGeometry(1, 22), dp = disc.attributes.position, uv = disc.attributes.uv;
    for (let i = 0; i < dp.count; i++) { const x = dp.getX(i), y = dp.getY(i); dp.setZ(i, (x * x + y * y) * .16); uv.setXY(i, x * .5 + .5, y * .5 + .5); }
    disc.computeVertexNormals();
    for (let i = 0; i < 11; i++) {
      const t = .05 + i * .088, p = curve.getPointAt(Math.min(t, 1)), s = .085 * (1 - t * .5), a = i * Math.PI / 2 + .4;
      for (const sd of [1, -1]) {
        const out = V3(Math.cos(a) * sd, 0, Math.sin(a) * sd);
        const pos = p.clone().addScaledVector(out, s * .95);
        const nrm = out.clone().multiplyScalar(.75).add(V3(0, .65, 0)).normalize();
        const q = new THREE.Quaternion().setFromUnitVectors(ZZ, nrm);
        leaves.push({ geo: paint(disc.clone(), claro.clone().lerp(R() < .5 ? oscuro : azul, R() * .7)), m: Mq(pos, q, s) });
      }
    }
    return [{ geo: bake(twig), mat: MAT.mate }, { geo: bake(leaves), mat: MAT.hojaMate }];
  }

  function buildHelecho(def) {
    const tw = [], lv = [], col = C(def.color);
    const curve = new THREE.CatmullRomCurve3([V3(0, 0, 0), V3(.02, .3, .03), V3(-.01, .58, .06), V3(.03, .84, .12)]);
    tw.push({ geo: paint(new THREE.TubeGeometry(curve, 24, .006, 5), tono(col, { l: .7 })) });
    const pinna = petalo({ w: .05, h: .2, cup: .25, bend: -.06, serra: .2, prof: PROF.lanza, shade: .75, tint: leafTint(tono(col, { l: .7 }).getStyle(), tono(col, { l: 1.15 }).getStyle()), segW: 3, segH: 9 });
    for (let i = 0; i < 16; i++) {
      const t = Math.min(.08 + i * .058, 1), p = curve.getPointAt(t), s = (1 - t * .78) * (i < 2 ? .8 : 1);
      for (const sd of [1, -1]) {
        const dir = V3(sd, .35 + t * .4, .15).normalize();
        lv.push({ geo: pinna, m: Mq(p.clone().add(V3(0, sd * .008, 0)), basisQuat(dir, V3(0, .2, 1)), s) });
      }
    }
    lv.push({ geo: pinna, m: Mq(curve.getPointAt(1), basisQuat(curve.getTangentAt(1), ZZ), .3) });
    return [{ geo: bake(tw), mat: MAT.mate }, { geo: bake(lv), mat: MAT.hoja }];
  }

  function buildRuscus(def) {
    const tw = [], lv = [], col = C(def.color), R = rng(hashId(def.id) + 61);
    const curve = new THREE.CatmullRomCurve3([V3(0, 0, 0), V3(.02, .3, .02), V3(.06, .58, .06), V3(.14, .8, .14)]);
    tw.push({ geo: paint(new THREE.TubeGeometry(curve, 20, .005, 5), tono(col, { l: .8 })) });
    const hoja = petalo({ w: .075, h: .15, cup: .3, bend: -.05, prof: PROF.lanza, shade: .8, tint: leafTint(tono(col, { l: .7 }).getStyle(), tono(col, { l: 1.15 }).getStyle()), segW: 4, segH: 8 });
    for (let i = 0; i < 20; i++) {
      const t = .08 + i * .047, p = curve.getPointAt(Math.min(t, 1)), sd = i % 2 ? 1 : -1, a = i * 2.2;
      const dir = V3(Math.cos(a) * .9, .7, Math.sin(a) * .9).normalize();
      lv.push({ geo: hoja, m: Mq(p.clone().addScaledVector(dir, .004 * sd), basisQuat(dir, UP), (1 - t * .4) * (.9 + R() * .2)) });
    }
    return [{ geo: bake(tw), mat: MAT.mate }, { geo: bake(lv), mat: MAT.hoja }];
  }

  function buildMonstera(def) {
    const col = C(def.color);
    const curve = new THREE.CatmullRomCurve3([V3(0, 0, 0), V3(.02, .4, 0), V3(.08, .72, .06)]);
    const tallo = paint(new THREE.TubeGeometry(curve, 16, .01, 6), tono(col, { l: .85 }));
    const g = new THREE.PlaneGeometry(1, 1, 12, 16), p = g.attributes.position, c = new Float32Array(p.count * 3);
    const osc = tono(col, { l: .75 }), cl = tono(col, { l: 1.15 });
    for (let i = 0; i < p.count; i++) {
      const u = p.getX(i) * 2, v = p.getY(i) + .5, w = .62, h = .66;
      p.setXYZ(i, u * w * .5, v * h, -.3 * u * u * w * .5 + -.16 * v * v * h + .03 * Math.sin(u * 5) * v);
      c.set(rgbArr(osc.clone().lerp(cl, Math.pow(1 - Math.abs(u), 4) * .4 + v * .3)), i * 3);
    }
    g.setAttribute('color', new THREE.BufferAttribute(c, 3));
    g.computeVertexNormals();
    return [{ geo: bake([{ geo: tallo }]), mat: MAT.mate }, { geo: bake([{ geo: g, m: Mq(V3(.08, .7, .06), basisQuat(V3(.25, 1, .55), UP)) }]), mat: MAT.monstera }];
  }

  function buildPittosporum(def) {
    const tw = [], lv = [], col = C(def.color), R = rng(hashId(def.id) + 67);
    const curve = new THREE.CatmullRomCurve3([V3(0, 0, 0), V3(.03, .35, .02), V3(-.01, .62, .03), V3(.02, .82, .04)]);
    tw.push({ geo: paint(new THREE.TubeGeometry(curve, 18, .007, 5), '#5b4a38') });
    const hoja = petalo({ w: .085, h: .17, cup: .45, bend: -.06, curl: .12, prof: PROF.egg, shade: .75, tint: leafTint(tono(col, { l: .7 }).getStyle(), tono(col, { l: 1.2 }).getStyle()), segW: 5, segH: 8 });
    for (const [t, n, s] of [[.3, 5, .8], [.52, 7, .9], [.75, 8, .95], [1, 10, 1]]) {
      const p = curve.getPointAt(t);
      for (let k = 0; k < n; k++) {
        const a = k * TAU / n + R() * .3, el = .55 + R() * .5;
        const dir = V3(Math.cos(a) * Math.sin(el), Math.cos(el), Math.sin(a) * Math.sin(el));
        lv.push({ geo: hoja, m: Mq(p, basisQuat(dir, UP), s * (.85 + R() * .3)) });
      }
    }
    return [{ geo: bake(tw), mat: MAT.mate }, { geo: bake(lv), mat: MAT.brillo }];
  }

  function buildEsparraguera(def) {
    const tw = [], lv = [], col = C(def.color), R = rng(hashId(def.id) + 71);
    const curve = new THREE.CatmullRomCurve3([V3(0, 0, 0), V3(.02, .3, .02), V3(.05, .6, .06), V3(.1, .82, .1)]);
    tw.push({ geo: paint(new THREE.TubeGeometry(curve, 18, .004, 4), tono(col, { l: .8 })) });
    for (let i = 0; i < 10; i++) {
      const t = .2 + i * .085, p = curve.getPointAt(Math.min(t, 1)), s = .3 * (1 - t * .55), a = i * 2.3;
      const g = new THREE.PlaneGeometry(.6 * s, s, 2, 3).translate(0, s * .5, 0);
      paint(g, col.clone().multiplyScalar(.95 + R() * .1));
      const dir = V3(Math.cos(a), .3, Math.sin(a)).normalize();
      lv.push({ geo: g, m: Mq(p, basisQuat(dir, UP)) });
    }
    return [{ geo: bake(tw), mat: MAT.mate }, { geo: bake(lv), mat: MAT.esparraguera }];
  }

  function buildOlivo(def) {
    const tw = [], lv = [], col = C(def.color), R = rng(hashId(def.id) + 73), plata = col.clone().lerp(C('#e5e9e0'), .45);
    const curve = new THREE.CatmullRomCurve3([V3(0, 0, 0), V3(.02, .3, .01), V3(-.02, .58, .03), V3(.03, .84, .05)]);
    tw.push({ geo: paint(new THREE.TubeGeometry(curve, 18, .006, 5), '#6e6a52') });
    for (let i = 0; i < 20; i++) {
      const t = .12 + i * .045, p = curve.getPointAt(Math.min(t, 1)), a = i * 1.9;
      const c = R() < .4 ? plata : col.clone().lerp(plata, R() * .3);
      const hoja = paint(petalo({ w: .03, h: .17, cup: .5, bend: -.06, prof: PROF.lanza, shade: .8, color: '#ffffff', segW: 3, segH: 7, seed: i }), c);
      const dir = V3(Math.cos(a), .9, Math.sin(a)).normalize();
      lv.push({ geo: hoja, m: Mq(p, basisQuat(dir, UP), 1 - t * .35) });
    }
    return [{ geo: bake(tw), mat: MAT.mate }, { geo: bake(lv), mat: MAT.hojaMate }];
  }

  const BUILD = {
    rosa: buildRosa, clavel: buildClavel, girasol: buildGirasol, lirio: buildLirio, orquidea: buildOrquidea,
    astromelia: buildAstromelia, tulipan: buildTulipan, margarita: buildMargarita, gerbera: buildGerbera,
    crisantemo: buildCrisantemo, hortensia: buildHortensia, paniculata: buildPaniculata,
    eucalipto: buildEucalipto, helecho: buildHelecho, ruscus: buildRuscus, monstera: buildMonstera,
    pittosporum: buildPittosporum, esparraguera: buildEsparraguera, olivo: buildOlivo,
  };
  // rol: 0 focal (centro), 1 principal, 2 relleno, 3 follaje · alza: hunde o levanta la cabeza · cara: cuánto mira hacia afuera
  const ASPECTO = {
    rosa: { rol: 1, hoja: 'rosa', area: .13, cara: .3 },
    clavel: { rol: 1, hoja: 'lanza', area: .12, cara: .35 },
    girasol: { rol: 0, hoja: 'ancha', area: .2, alza: .05, cara: .85 },
    lirio: { rol: 0, hoja: 'lanza', area: .22, cara: .45 },
    orquidea: { rol: 0, area: .17, alza: -.06, cara: .25 },
    astromelia: { rol: 2, hoja: 'lanza', area: .14, cara: .4 },
    tulipan: { rol: 1, hoja: 'cinta', area: .09, alza: -.02, cara: .15 },
    margarita: { rol: 2, area: .1, alza: -.02, cara: .6 },
    gerbera: { rol: 1, area: .13, cara: .7 },
    crisantemo: { rol: 2, hoja: 'lanza', area: .11, cara: .2 },
    hortensia: { rol: 0, area: .2, alza: -.04, cara: .3 },
    paniculata: { rol: 3, fino: true, area: .1, alza: -.05, cara: .2 },
    eucalipto: { rol: 3, fino: true, area: .08, alza: -.2, cara: .4 },
    helecho: { rol: 3, fino: true, area: .08, alza: -.25, cara: .55 },
    ruscus: { rol: 3, fino: true, area: .07, alza: -.22, cara: .5 },
    monstera: { rol: 3, fino: true, area: .1, alza: -.32, cara: .75 },
    pittosporum: { rol: 3, fino: true, area: .08, alza: -.2, cara: .4 },
    esparraguera: { rol: 3, fino: true, area: .07, alza: -.18, cara: .5 },
    olivo: { rol: 3, fino: true, area: .07, alza: -.2, cara: .45 },
  };

  // Modelos .glb de la BD (modelos_3d.tipo_geometria = glb). Si falla la carga se usa el procedural.
  const gltf = new GLTFLoader(), glbCache = {};
  function cargarGlb(url) {
    return glbCache[url] ??= gltf.loadAsync(url).then(r => {
      const o = r.scene, box = new THREE.Box3().setFromObject(o), size = box.getSize(V3()), c = box.getCenter(V3());
      const k = .38 / Math.max(size.x, size.y, size.z, 1e-6);
      o.position.set(-c.x * k, -box.min.y * k, -c.z * k); o.scale.setScalar(k);
      o.traverse(m => { if (m.isMesh) { m.castShadow = m.receiveShadow = true; m.userData.shared = true; } });
      const g = new THREE.Group(); g.add(o); return g;
    });
  }

  const headCache = {};
  function makeHead(def) {
    const tpl = headCache[def.id] || (headCache[def.id] = (BUILD[def.kind] || buildRosa)(def));
    const g = new THREE.Group();
    for (const { geo, mat } of tpl) { const m = new THREE.Mesh(geo, mat); m.castShadow = m.receiveShadow = true; m.userData.shared = true; g.add(m); }
    if (def.glb) {
      cargarGlb(def.glb).then(modelo => { g.clear(); g.add(modelo.clone(true)); }).catch(() => {});
    }
    return g;
  }

  /* ================= Tallos ================= */
  const stemsRoot = new THREE.Group(); world.add(stemsRoot);
  class PartCurve extends THREE.Curve {
    constructor(c, g) { super(); this.c = c; this.g = g; }
    getPoint(t, o = new THREE.Vector3()) { return this.c.getPoint(t * this.g, o); }
  }
  const HOJAS = { rosa: () => GEO.hojaRosa(), lanza: () => GEO.hojaLanza(), ancha: () => GEO.hojaAncha(), cinta: () => GEO.hojaCinta() };

  class Stem {
    constructor(def, uid, delay = 0) {
      this.def = def; this.uid = uid; this.delay = delay;
      this.asp = ASPECTO[def.kind] ?? ASPECTO.rosa;
      const R = rng(uid * 7919 + 13);
      this.twist = R() * TAU; this.sv = .9 + R() * .18;
      this.orden = this.asp.rol + (R() - .5) * 1.2;
      this.area = this.asp.area * Math.pow(def.escala || 1, 2);
      this.jit = V3((R() - .5) * .06, (R() - .5) * .1, (R() - .5) * .06);
      this.group = new THREE.Group(); this.group.visible = false;
      this.tube = new THREE.Mesh(new THREE.BufferGeometry(), this.asp.fino ? MAT.rama : MAT.tallo);
      this.tube.castShadow = true;
      this.head = makeHead(def);
      this.group.add(this.tube, this.head);
      this.leaves = [];
      if (this.asp.hoja) {
        const cinta = this.asp.hoja === 'cinta', n = cinta ? 2 : (R() < .55 ? 2 : 1);
        for (let i = 0; i < n; i++) {
          const m = new THREE.Mesh(HOJAS[this.asp.hoja](), MAT.hoja); m.castShadow = true;
          m.userData = { shared: true, lt: cinta ? .12 + i * .1 : .38 + R() * .16 + i * .12, ang: R() * TAU, s: (cinta ? 1 : .85) + R() * .3 };
          this.leaves.push(m); this.group.add(m);
        }
      }
      this.grow = 0; this.target = 1; this.dirty = true; this.dead = false;
      stemsRoot.add(this.group);
    }
    setTarget(B, C2, P, D) {
      if (!this.P) { this.B = B.clone(); this.C = C2.clone(); this.P = P.clone(); this.D = D.clone(); }
      this.Bt = B; this.Ct = C2; this.Pt = P; this.Dt = D; this.dirty = true;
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
      this.curve = curve;
      this.tube.geometry.dispose();
      this.tube.geometry = new THREE.TubeGeometry(new PartCurve(curve, g), 24, this.asp.fino ? .009 : .016, 6, false);
      const tip = curve.getPoint(g), tan = curve.getTangent(g).normalize();
      this.head.position.copy(tip);
      this.head.quaternion.setFromUnitVectors(UP, tan).multiply(new THREE.Quaternion().setFromAxisAngle(UP, this.twist));
      const hs = easeOutBack(clamp((this.grow - .3) / .7)) * this.sv * (this.def.escala || 1);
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
  let VI = null, domo = null;

  /* ================= Bases (medidas de detalles_base) ================= */
  const vaseMatCache = {};
  function vaseMats(tipo, hex) {
    const k = `${tipo}|${hex ?? ''}`;
    if (vaseMatCache[k]) return vaseMatCache[k];
    let m;
    if (tipo === 'jarron') {
      const vidrio = new THREE.MeshPhysicalMaterial({ color: '#ffffff', transmission: 1, thickness: .2, roughness: .02, ior: 1.45, attenuationColor: hex ? C(hex) : C('#d3ece6'), attenuationDistance: 3, specularIntensity: 1, clearcoat: 1, clearcoatRoughness: .02, side: THREE.DoubleSide });
      m = { exterior: vidrio };
    } else if (tipo === 'caja') {
      const tela = C(hex ?? '#C4455A');
      m = {
        exterior: new THREE.MeshPhysicalMaterial({ color: tela, map: TEX.lino(), roughness: .82, sheen: .8, sheenRoughness: .5, sheenColor: tono(tela, { l: 1.6, s: .6 }) }),
        interior: new THREE.MeshStandardMaterial({ color: tono(tela, { l: 1.9, s: .5 }), roughness: .9, side: THREE.BackSide }),
        vivo: new THREE.MeshPhysicalMaterial({ color: tono(tela, { l: 1.75, s: .55 }), roughness: .5, sheen: 1, sheenColor: C('#ffffff') }),
      };
    } else if (tipo === 'canasta') {
      m = {
        exterior: new THREE.MeshStandardMaterial({ map: TEX.mimbre(), color: hex ? C(hex) : C('#ffffff'), roughness: .85 }),
        interior: new THREE.MeshStandardMaterial({ map: TEX.mimbre(), color: '#9c8a6e', roughness: .9, side: THREE.BackSide }),
        cuerda: new THREE.MeshStandardMaterial({ color: hex ? tono(hex, { l: .9 }) : '#c09358', roughness: .8 }),
      };
    } else if (tipo === 'centro') {
      m = { exterior: new THREE.MeshPhysicalMaterial({ map: TEX.gres(), color: hex ? C(hex) : C('#ffffff'), roughness: .4, clearcoat: .7, clearcoatRoughness: .3, side: THREE.DoubleSide }) };
    } else {
      const papel = C(hex ?? '#E8D3BC');
      m = {
        exterior: new THREE.MeshPhysicalMaterial({ map: TEX.papel(), color: papel, roughness: .85, sheen: .4, sheenColor: C('#ffffff'), side: THREE.DoubleSide }),
        interior: new THREE.MeshPhysicalMaterial({ map: TEX.papel(), color: C('#fbf7f1'), roughness: .85, sheen: .4, sheenColor: C('#ffffff'), side: THREE.DoubleSide }),
        celofan: new THREE.MeshPhysicalMaterial({ color: '#ffffff', transparent: true, opacity: .09, roughness: .04, clearcoat: 1, clearcoatRoughness: .05, specularIntensity: 1.2, side: THREE.DoubleSide, depthWrite: false }),
      };
    }
    return (vaseMatCache[k] = m);
  }

  // Medidas reales (cm) de detalles_base → unidades 3D, acotadas para que el arreglo se vea bien
  function medidas(base, forma) {
    const d = base?.detalle_base;
    const POR_DEFECTO = { jarron: [10, 25], caja: [20, 15], canasta: [25, 12], centro: [18, 10], ramo: [30, 40] };
    const [dia, alto] = d && d.diametro_apertura_cm > 0 && d.altura_cm > 0 ? [d.diametro_apertura_cm, d.altura_cm] : POR_DEFECTO[forma];
    return { R: clamp(dia * CM / 2, .28, forma === 'ramo' ? .9 : 1.0), H: clamp(alto * CM * (forma === 'ramo' ? .6 : 1), .5, 1.9) };
  }

  function latheDe(pts, segs = 96) { return new THREE.LatheGeometry(pts, segs); }
  function radioEn(pts) {
    return y => {
      if (y <= pts[0].y) return pts[0].x;
      for (let i = 1; i < pts.length; i++) if (pts[i].y >= y) { const a = pts[i - 1], b = pts[i]; return a.x + (b.x - a.x) * ((y - a.y) / Math.max(1e-6, b.y - a.y)); }
      return pts[pts.length - 1].x;
    };
  }
  const musgo = (r, y) => { const m = new THREE.Mesh(new THREE.CircleGeometry(r, 48).rotateX(-Math.PI / 2), MAT.musgo); m.position.y = y; m.receiveShadow = true; return m; };

  function buildJarron(R, H, mats) {
    const t = .022, tb = .09, g = new THREE.Group();
    const perfil = [V2(.0005, 0)];
    for (let i = 0; i <= 6; i++) { const a = -Math.PI / 2 + i / 6 * Math.PI / 2; perfil.push(V2(R - .03 + Math.cos(a) * .03, .03 + Math.sin(a) * .03)); }
    perfil.push(V2(R, H - .01));
    for (let i = 0; i <= 8; i++) { const a = i / 8 * Math.PI; perfil.push(V2(R - t / 2 + Math.cos(a) * t / 2, H - .01 + Math.sin(a) * .012)); }
    perfil.push(V2(R - t, H - .03), V2(R - t, tb + .02), V2(R - t - .02, tb), V2(.0005, tb));
    const vidrio = new THREE.Mesh(latheDe(perfil, 96), mats.exterior);
    vidrio.receiveShadow = true;
    g.add(vidrio);
    const ay = H * .6, agua = [V2(.0005, tb + .004), V2(R - t - .021, tb + .004), V2(R - t - .004, tb + .03), V2(R - t - .004, ay), V2(.0005, ay)];
    g.add(new THREE.Mesh(latheDe(agua, 64), MAT.agua));
    return { group: g, info: { H, R, mouthR: R - t, baseR: R - t - .02, pieR: R, radiusAt: () => R, fondoY: tb + .03 } };
  }

  function buildCaja(R, H, mats) {
    const g = new THREE.Group(), bandaH = H * .2;
    const cuerpo = new THREE.Mesh(new THREE.CylinderGeometry(R, R, H - bandaH * .5, 96, 1, true).translate(0, (H - bandaH * .5) / 2, 0), mats.exterior);
    const fondo = new THREE.Mesh(new THREE.CircleGeometry(R, 64).rotateX(Math.PI / 2), mats.exterior);
    const banda = new THREE.Mesh(new THREE.CylinderGeometry(R * 1.025, R * 1.025, bandaH, 96, 1, true).translate(0, H - bandaH / 2, 0), mats.exterior);
    const tapaAro = new THREE.Mesh(new THREE.RingGeometry(R * .985, R * 1.025, 96).rotateX(-Math.PI / 2).translate(0, H, 0), mats.exterior);
    const dentro = new THREE.Mesh(new THREE.CylinderGeometry(R * .985, R * .985, H, 96, 1, true).translate(0, H / 2, 0), mats.interior);
    g.add(cuerpo, fondo, banda, tapaAro, dentro);
    for (const [y, r] of [[H, R * 1.025], [H - bandaH, R * 1.025], [.012, R]]) {
      const v = new THREE.Mesh(new THREE.TorusGeometry(r, .011, 8, 120).rotateX(Math.PI / 2), mats.vivo); v.position.y = y; g.add(v);
    }
    g.add(musgo(R * .98, H * .93));
    // Tapa apoyada detrás de la caja
    const Rl = R * 1.03, tapa = new THREE.Group();
    tapa.add(new THREE.Mesh(new THREE.CylinderGeometry(Rl, Rl, .03, 96), mats.exterior));
    tapa.add(new THREE.Mesh(new THREE.CylinderGeometry(Rl, Rl, bandaH, 96, 1, true).translate(0, -bandaH / 2, 0), mats.exterior));
    tapa.add(new THREE.Mesh(new THREE.CylinderGeometry(Rl * .99, Rl * .99, bandaH, 96, 1, true).translate(0, -bandaH / 2, 0), mats.interior));
    const vt = new THREE.Mesh(new THREE.TorusGeometry(Rl, .011, 8, 120).rotateX(Math.PI / 2), mats.vivo); vt.position.y = .015; tapa.add(vt);
    const inc = -(Math.PI / 2 - .3);
    tapa.rotation.x = inc;
    tapa.position.set(0, Rl * Math.abs(Math.sin(inc)) + bandaH * .3, -(R + Rl * Math.cos(inc) + bandaH * .4));
    g.add(tapa);
    return { group: g, info: { H, R, mouthR: R * .97, baseR: R * .85, pieR: R * 1.03, radiusAt: () => R, fondoY: H * .55 } };
  }

  function buildCanasta(R, H, mats) {
    const g = new THREE.Group();
    const norm = [[.72, 0], [.75, .03], [.86, .4], [.96, .8], [1, 1]];
    const pts = new THREE.SplineCurve(norm.map(([r, y]) => V2(r * R, y * H))).getSpacedPoints(60);
    const exterior = new THREE.Mesh(latheDe([V2(.0005, 0), ...pts], 96), mats.exterior);
    const inner = pts.map(p => V2(Math.max(.01, p.x - .03), p.y)).reverse();
    const interior = new THREE.Mesh(latheDe([...inner, V2(.0005, .03)], 96), mats.interior);
    g.add(exterior, interior, musgo(R * .94, H * .9));
    const trenza = (radio, y, grosor, vueltas) => {
      for (const fase of [0, Math.PI]) {
        const p = []; for (let i = 0; i < 360; i++) { const a = i / 360 * TAU, tw = a * vueltas + fase, rr = radio + Math.cos(tw) * grosor; p.push(V3(Math.sin(a) * rr, y + Math.sin(tw) * grosor, Math.cos(a) * rr)); }
        g.add(new THREE.Mesh(new THREE.TubeGeometry(new THREE.CatmullRomCurve3(p, true), 720, grosor * .95, 6, true), mats.cuerda));
      }
    };
    trenza(R + .006, H + .008, .02, 34);
    trenza(R * .74, .03, .016, 30);
    // Asa trenzada
    const alto = R * 1.25 + .25, arco = t => V3(lerp(-R * .96, R * .96, t), H + Math.sin(Math.PI * t) * alto, 0);
    for (const fase of [0, Math.PI]) {
      const p = []; for (let i = 0; i <= 120; i++) { const t = i / 120, c = arco(t), tw = t * 40 + fase; p.push(c.add(V3(0, Math.cos(tw) * .02, Math.sin(tw) * .022))); }
      g.add(new THREE.Mesh(new THREE.TubeGeometry(new THREE.CatmullRomCurve3(p), 240, .02, 6), mats.cuerda));
    }
    const nucleo = []; for (let i = 0; i <= 40; i++) nucleo.push(arco(i / 40));
    g.add(new THREE.Mesh(new THREE.TubeGeometry(new THREE.CatmullRomCurve3(nucleo), 80, .022, 6), mats.cuerda));
    return { group: g, info: { H, mouthR: R * .94, baseR: R * .65, pieR: R * .78, radiusAt: radioEn(pts), fondoY: H * .5, asa: { arco, alto } } };
  }

  function buildCentro(R, H, mats) {
    const g = new THREE.Group();
    const norm = [[.48, 0], [.5, .03], [.4, .1], [.24, .2], [.22, .28], [.34, .34], [.64, .5], [.87, .7], [.98, .9], [1, 1]];
    const pts = new THREE.SplineCurve(norm.map(([r, y]) => V2(r * R, y * H))).getSpacedPoints(70);
    const t = .035;
    const interior = [];
    for (let i = pts.length - 1; i >= 0; i--) { const p = pts[i]; if (p.y < H * .36) break; interior.push(V2(Math.max(.01, p.x - t), p.y)); }
    const top = pts[pts.length - 1];
    const perfil = [V2(.0005, 0), ...pts, V2(top.x - t * .5, top.y + t * .35), ...interior, V2(.0005, H * .36)];
    g.add(new THREE.Mesh(latheDe(perfil, 96), mats.exterior), musgo(R * .9, H * .88));
    return { group: g, info: { H, mouthR: R * .92, baseR: R * .45, pieR: R * .5, radiusAt: radioEn(pts), fondoY: H * .5 } };
  }

  function buildRamo(R, H, mats) {
    const g = new THREE.Group(), yTie = H * .32, rTie = .075;
    const radio = (y, extra = 0) => y < yTie ? rTie * (1 + (yTie - y) * 1.6) : rTie + (R - rTie) * Math.pow((y - yTie) / (H - yTie), .75) + extra;
    const hoja = (a0, span, y0, y1, esc, mat, seed, celofan = false) => {
      const geo = new THREE.PlaneGeometry(1, 1, 12, 16), p = geo.attributes.position, uv = geo.attributes.uv, R2 = rng(seed), ph = R2() * TAU;
      for (let i = 0; i < p.count; i++) {
        const u = p.getX(i) + .5, v = p.getY(i) + .5;
        const pico = Math.sin(Math.PI * u) * .12 * (H - yTie);
        const y = lerp(y0, y1 + pico, v), a = a0 + (u - .5) * span;
        let r = radio(y) * esc + Math.pow(v, 3) * .22 + (celofan ? .05 : 0);
        r += Math.sin(u * 11 + v * 7 + ph) * .014 * v + (celofan ? Math.sin(u * 31 + v * 23 + ph) * .018 * v : 0);
        p.setXYZ(i, Math.sin(a) * r, y, Math.cos(a) * r);
        uv.setXY(i, u * span, v * 2);
      }
      geo.computeVertexNormals();
      const m = new THREE.Mesh(geo, mat); m.castShadow = !celofan; m.receiveShadow = true; return m;
    };
    for (let i = 0; i < 6; i++) g.add(hoja(i * TAU / 6 + .5, 1.35, yTie - .1, H * 1.06, .9, mats.interior, i + 10));
    for (let i = 0; i < 7; i++) g.add(hoja(i * TAU / 7, 1.2, yTie - .16, H, 1, mats.exterior, i + 1));
    for (let i = 0; i < 2; i++) g.add(hoja(i * Math.PI + .9, 2.6, yTie - .18, H * 1.1, 1.08, mats.celofan, i + 30, true));
    // Haz de tallos debajo del amarre (se arma con los tallos reales en relayout)
    const haz = new THREE.Mesh(new THREE.BufferGeometry(), MAT.tallo); haz.castShadow = true; g.add(haz);
    return { group: g, info: { H, mouthR: R * .85, baseR: rTie, pieR: .2, radiusAt: y => radio(y), fondoY: yTie, ramo: { yTie, rTie, haz } } };
  }

  // Parámetros del domo de flores por forma
  const DOMO = {
    jarron: { spread: 1.0, aplanar: 1.0, borde: .22, alto: .9, abre: 1 },
    caja: { spread: 1.05, aplanar: .72, borde: .05, alto: .42, abre: 1.12 },
    canasta: { spread: 1.05, aplanar: .85, borde: .1, alto: .6, abre: 1.05 },
    centro: { spread: 1.5, aplanar: .56, borde: .1, alto: .45, abre: 1.18 },
    ramo: { spread: 1.0, aplanar: .9, borde: .05, alto: .45, abre: 1 },
  };
  // Dónde va el listón en cada forma
  function anclaListon(forma, info) {
    const { H } = info;
    if (forma === 'jarron') return { y: H * .55, r: info.radiusAt() + .012, ancho: .13, escala: .82, colas: .4 };
    if (forma === 'caja') return { y: H * .42, r: info.radiusAt() + .012, ancho: .17, escala: 1, colas: .34 };
    if (forma === 'centro') { const y = H * .62; return { y, r: info.radiusAt(y) + .012, ancho: .11, escala: .8, colas: .28, pendiente: true }; }
    if (forma === 'ramo') return { y: info.ramo.yTie, r: info.ramo.rTie + .03, ancho: .15, escala: 1.15, colas: .85 };
    return { asa: true, escala: .78, colas: .32 };   // canasta: chongo en el asa
  }

  /* ================= Listones y chongos ================= */
  // Tira de listón a lo largo de una línea central, con ancho y dirección lateral por punto
  function cintaGeo({ c, s, a }, { corte = false } = {}) {
    const n = c.length, cols = 3, pos = new Float32Array(n * cols * 3), uv = new Float32Array(n * cols * 2), idx = [];
    const ref = Math.max(...a); let largo = 0;
    for (let i = 0; i < n; i++) {
      if (i) largo += c[i].distanceTo(c[i - 1]);
      for (let j = 0; j < cols; j++) {
        const p = c[i].clone().addScaledVector(s[i], (j / (cols - 1) - .5) * a[i]);
        if (corte && i === n - 1 && j === 1) p.copy(c[i - 1]).lerp(c[i], .2);
        pos.set([p.x, p.y, p.z], (i * cols + j) * 3);
        uv.set([largo / ref, j / (cols - 1)], (i * cols + j) * 2);
      }
    }
    for (let i = 0; i < n - 1; i++) for (let j = 0; j < cols - 1; j++) { const A = i * cols + j, B = A + 1, Cc = A + cols, D = Cc + 1; idx.push(A, Cc, B, B, Cc, D); }
    const g = new THREE.BufferGeometry();
    g.setAttribute('position', new THREE.BufferAttribute(pos, 3)); g.setAttribute('uv', new THREE.BufferAttribute(uv, 2));
    g.setIndex(idx); g.computeVertexNormals();
    return g;
  }
  // Lazo (loop) que sale del nudo hacia +x (lado 1) o -x (lado -1)
  function lazoLinea(L, d, w, inclina, lado, zoff = 0, segs = 30) {
    const c = [], s = [], a = [], ax = ZZ, ang = inclina * lado;
    for (let i = 0; i <= segs; i++) {
      const f = i / segs * TAU, x = L * (1 - Math.cos(f)) / 2;
      const sf = Math.sin(f), z = d * sf * (sf < 0 ? .22 : 1) * (.55 + .45 * (1 - Math.cos(f)) / 2) + zoff + d * .12;
      const y = -L * .1 * Math.pow(Math.sin(f / 2), 2);
      c.push(V3(x * lado, y, z).applyAxisAngle(ax, ang));
      s.push(V3(0, 1, 0).applyAxisAngle(ax, ang));
      a.push(w * (.3 + .7 * Math.pow(Math.sin(f / 2), .6)));
    }
    return { c, s, a };
  }
  function colaLinea(largo, w, lado, abre = .3, segs = 22) {
    const c = [], s = [], a = [];
    for (let i = 0; i <= segs; i++) {
      const t = i / segs;
      c.push(V3(lado * (.02 + abre * largo * t), -largo * t, .03 + .07 * t + .03 * Math.sin(t * Math.PI * 1.3)));
    }
    for (let i = 0; i <= segs; i++) {
      const t = i / segs, T = c[Math.min(segs, i + 1)].clone().sub(c[Math.max(0, i - 1)]).normalize();
      const lat = new THREE.Vector3().crossVectors(ZZ, T).normalize().applyAxisAngle(T, .55 * Math.sin(t * Math.PI * 1.4) * lado);
      s.push(lat); a.push(w * (.6 + .4 * t));
    }
    return { c, s, a };
  }
  function nudoLinea(w, rx = .036, rz = .026, segs = 24) {
    const c = [], s = [], a = [];
    for (let i = 0; i <= segs; i++) { const f = i / segs * TAU; c.push(V3(Math.cos(f) * rx, 0, rz + Math.sin(f) * rz * .9)); s.push(V3(0, 1, 0)); a.push(w * .6); }
    return { c, s, a };
  }
  function transformarLinea(l, m) {
    const nm = new THREE.Matrix3().setFromMatrix4(m);
    return { c: l.c.map(p => p.clone().applyMatrix4(m)), s: l.s.map(v => v.clone().applyMatrix3(nm).normalize()), a: l.a };
  }

  function chongoGeo(tipo, { colas = .32 } = {}) {
    const w = .1, L = .3, d = .12, gs = [];
    if (tipo === 'pompon') {
      const anillo = (n, e, largo, z0) => {
        for (let k = 0; k < n; k++) {
          const a = k * TAU / n + e;
          const X = V3(Math.cos(a) * Math.sin(e), Math.sin(a) * Math.sin(e), Math.cos(e)).normalize();
          const Y = new THREE.Vector3().crossVectors(ZZ, X).normalize();
          if (Y.lengthSq() < 1e-6) Y.set(0, 1, 0);
          const Z = new THREE.Vector3().crossVectors(X, Y);
          const m = new THREE.Matrix4().makeBasis(X, Y, Z).setPosition(0, 0, z0);
          gs.push(cintaGeo(transformarLinea(lazoLinea(largo, largo * .38, w * .85, 0, 1), m)));
        }
      };
      anillo(11, 1.25, L * .85, 0);
      anillo(7, .75, L * .7, .03);
      anillo(4, .3, L * .5, .06);
      return mergeGeometries(gs);
    }
    gs.push(cintaGeo(lazoLinea(L, d, w, .3, 1)), cintaGeo(lazoLinea(L, d, w, .3, -1)));
    if (tipo === 'doble') gs.push(cintaGeo(lazoLinea(L * .72, d * .8, w * .9, -.18, 1, .05)), cintaGeo(lazoLinea(L * .72, d * .8, w * .9, -.18, -1, .05)));
    gs.push(cintaGeo(nudoLinea(w, .038, tipo === 'doble' ? .04 : .03)));
    if (colas > 0) gs.push(cintaGeo(colaLinea(colas, w, 1), { corte: true }), cintaGeo(colaLinea(colas * .88, w, -1), { corte: true }));
    return mergeGeometries(gs);
  }

  const listonMatCache = {};
  function materialListon(estilo, hex) {
    const k = `${estilo}|${hex}`;
    if (listonMatCache[k]) return listonMatCache[k];
    const col = C(hex), comun = { side: THREE.DoubleSide };
    let m;
    switch (estilo) {
      case 'organza':
        m = new THREE.MeshPhysicalMaterial({ ...comun, color: col, map: TEX.organza(), transparent: true, opacity: .9, roughness: .3, sheen: 1, sheenColor: tono(col, { l: 1.4 }), depthWrite: false });
        break;
      case 'terciopelo':
        m = new THREE.MeshPhysicalMaterial({ ...comun, color: tono(col, { l: .85 }), roughness: .95, sheen: 1, sheenRoughness: .3, sheenColor: tono(col, { l: 1.6, s: .8 }) });
        break;
      case 'grosgrain':
        m = new THREE.MeshPhysicalMaterial({ ...comun, color: col, map: TEX.grosgrain(), bumpMap: TEX.grosgrain(), bumpScale: 1.5, roughness: .7, sheen: .3 });
        break;
      case 'metalizado':
        m = new THREE.MeshStandardMaterial({ ...comun, color: col, metalness: .88, roughness: .26 });
        break;
      case 'yute':
        m = new THREE.MeshStandardMaterial({ ...comun, color: '#ffffff', map: TEX.yute(), bumpMap: TEX.yute(), bumpScale: 2, roughness: 1 });
        break;
      default:
        m = new THREE.MeshPhysicalMaterial({ ...comun, color: col, roughness: .34, anisotropy: .5, sheen: .25, sheenColor: tono(col, { l: 1.3 }), clearcoat: .2, clearcoatRoughness: .35 });
    }
    return (listonMatCache[k] = m);
  }

  function crearChongo(tipo, mat, escala = 1, colas = .32) {
    const m = new THREE.Mesh(chongoGeo(tipo, { colas }), mat);
    m.castShadow = true; m.receiveShadow = true;
    const g = new THREE.Group(); g.add(m); g.scale.setScalar(escala);
    return g;
  }

  // Banda alrededor de la base, siguiendo su perfil
  function bandaGeo(radiusAt, y, ancho, off = 0, segs = 128) {
    const c = [], s = [], a = [];
    for (let i = 0; i <= segs; i++) {
      const f = i / segs * TAU, r = radiusAt(y) + off;
      c.push(V3(Math.sin(f) * r, y, Math.cos(f) * r));
      const r0 = radiusAt(y - ancho / 2) + off, r1 = radiusAt(y + ancho / 2) + off;
      s.push(V3(Math.sin(f) * (r1 - r0), ancho, Math.cos(f) * (r1 - r0)).normalize());
      a.push(ancho);
    }
    return cintaGeo({ c, s, a });
  }

  let listonRoot = null, listonClave = '';
  function syncListon(forzar = false) {
    if (!VI) return;
    const l = F.liston(), clave = `${VI.clave}|${l.estilo}|${l.hex}|${l.chongo}|${l.grande}`;
    if (!forzar && clave === listonClave) return;
    listonClave = clave;
    if (listonRoot) { const viejo = listonRoot; pop(viejo, 0, .2, () => { world.remove(viejo); disposeTree(viejo); }); listonRoot = null; }
    if (l.estilo === 'ninguno') return;
    const mat = materialListon(l.estilo, l.hex), A = VI.liston, g = new THREE.Group();
    const escala = A.escala * (l.grande ? 1.3 : 1);
    if (A.asa) {
      const t = .2, p = VI.asa.arco(t), q = VI.asa.arco(t + .01).sub(p).normalize();
      const n1 = V3(0, 0, 1), n2 = new THREE.Vector3().crossVectors(q, n1).normalize();
      const c = [], s = [], a = [];
      for (let i = 0; i <= 24; i++) { const f = i / 24 * TAU; c.push(p.clone().addScaledVector(n1, Math.cos(f) * .04).addScaledVector(n2, Math.sin(f) * .04)); s.push(q.clone()); a.push(.07); }
      g.add(shadowAll(new THREE.Mesh(cintaGeo({ c, s, a }), mat)));
      if (l.chongo !== 'ninguno') { const ch = crearChongo(l.chongo, mat, escala, A.colas); ch.position.copy(p).add(V3(0, 0, .05)); g.add(ch); }
    } else {
      const banda = new THREE.Mesh(bandaGeo(VI.radiusAt, A.y, A.ancho, A.r - VI.radiusAt(A.y)), mat);
      banda.receiveShadow = true; banda.castShadow = true; g.add(banda);
      if (l.chongo !== 'ninguno') {
        const ch = crearChongo(l.chongo, mat, escala, A.colas);
        ch.position.set(0, A.y, A.r + .025);
        if (A.pendiente) ch.rotation.x = -.25;
        g.add(ch);
      }
    }
    listonRoot = popRoot(g); world.add(listonRoot); pop(listonRoot, 1, .45);
  }

  /* ================= Animaciones de aparición ================= */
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

  /* ================= Podio y sombras de contacto ================= */
  const podioPerfil = [V2(.0005, -.2), V2(2.4, -.2), V2(2.42, -.19), V2(2.38, -.04), V2(2.36, -.012), V2(2.34, 0), V2(.0005, 0)];
  const podium = new THREE.Mesh(latheDe(podioPerfil, 160), new THREE.MeshStandardMaterial({ color: '#e2e3da', map: TEX.podio(), roughness: .85 }));
  podium.receiveShadow = true; world.add(podium);
  for (const [r0, r1, o] of [[2.14, 2.17, .06], [2.22, 2.225, .05]]) {
    const ring = new THREE.Mesh(new THREE.RingGeometry(r0, r1, 160), new THREE.MeshBasicMaterial({ color: '#000000', transparent: true, opacity: o, depthWrite: false }));
    ring.rotation.x = -Math.PI / 2; ring.position.y = .002; world.add(ring);
  }
  const sombraMat = new THREE.MeshBasicMaterial({ map: TEX.sombra(), transparent: true, depthWrite: false, opacity: .85 });
  function sombraContacto(r) { const m = new THREE.Mesh(new THREE.CircleGeometry(1, 48).rotateX(-Math.PI / 2), sombraMat); m.scale.setScalar(r); m.position.y = .003; m.renderOrder = -1; m.userData.shared = false; return m; }
  const sombraBase = sombraContacto(1); world.add(sombraBase);

  /* ================= Complementos ================= */
  function heartShape() {
    const s = new THREE.Shape();
    s.moveTo(0, -.5);
    s.bezierCurveTo(.12, -.35, .5, -.12, .5, .15);
    s.bezierCurveTo(.5, .42, .22, .52, 0, .3);
    s.bezierCurveTo(-.22, .52, -.5, .42, -.5, .15);
    s.bezierCurveTo(-.5, -.12, -.12, -.35, 0, -.5);
    return s;
  }
  const ORO = new THREE.MeshStandardMaterial({ color: '#d8b04a', metalness: .85, roughness: .28, side: THREE.DoubleSide });

  function buildChocolates(n) {
    const g = new THREE.Group(), hs = heartShape();
    const red = new THREE.MeshPhysicalMaterial({ color: '#94122d', roughness: .42, clearcoat: .6, clearcoatRoughness: .3 });
    const lidMat = new THREE.MeshPhysicalMaterial({ color: '#b5173d', roughness: .35, sheen: .6, sheenColor: C('#ff8fa8'), clearcoat: .8, clearcoatRoughness: .2 });
    const body = new THREE.ExtrudeGeometry(hs, { depth: .42, bevelEnabled: true, bevelThickness: .03, bevelSize: .03, bevelSegments: 3, curveSegments: 32 });
    body.rotateX(-Math.PI / 2); body.scale(.62, .62, .62); body.computeBoundingBox(); body.translate(0, -body.boundingBox.min.y, 0); body.computeBoundingBox();
    const lid = new THREE.ExtrudeGeometry(hs, { depth: .1, bevelEnabled: true, bevelThickness: .03, bevelSize: .035, bevelSegments: 3, curveSegments: 32 });
    lid.rotateX(-Math.PI / 2); lid.scale(.66, .66, .66); lid.computeBoundingBox();
    const alto = body.boundingBox.max.y - lid.boundingBox.min.y - .03 + lid.boundingBox.max.y + .004;
    for (let i = 0; i < n; i++) {
      const caja = new THREE.Group();
      const lidM = new THREE.Mesh(lid, lidMat); lidM.position.y = body.boundingBox.max.y - lid.boundingBox.min.y - .03;
      caja.add(new THREE.Mesh(body, red), lidM);
      const topY = lidM.position.y + lid.boundingBox.max.y + .004;
      for (const a of [.6, -.6]) { const s = new THREE.Mesh(new THREE.BoxGeometry(.6, .012, .05), ORO); s.position.set(0, topY, .02); s.rotation.y = a; caja.add(s); }
      const bow = crearChongo('clasico', ORO, .42, .18); bow.rotation.x = -Math.PI / 2 + .4; bow.position.set(0, topY + .02, .02); caja.add(bow);
      caja.position.y = i * alto * .98; caja.rotation.y = i * .35; caja.scale.setScalar(1 - i * .12);
      g.add(caja);
    }
    return { g: shadowAll(g), r: .45 };
  }

  /* ---------- Osito de peluche: pelo por capas (shell fur) ---------- */
  const TEX_OSO = {
    // Altura de cada fibra (canal verde = alphaMap): cada capa del pelo deja ver solo las fibras más altas
    pelusa: memo(() => canvasTex(512, 512, (c, W, H) => {
      c.fillStyle = '#000'; c.fillRect(0, 0, W, H);
      const R = rng(101);
      for (let i = 0; i < 30000; i++) {
        const v = 50 + R() * 205 | 0;
        c.fillStyle = `rgb(${v},${v},${v})`;
        c.beginPath(); c.arc(R() * W, R() * H, .8 + R() * .9, 0, TAU); c.fill();
      }
    }, { srgb: false })),
    fieltro: memo(() => canvasTex(128, 128, (c, W, H) => {
      c.fillStyle = '#f2f2f2'; c.fillRect(0, 0, W, H);
      const R = rng(103);
      for (let i = 0; i < 1800; i++) { c.fillStyle = `rgba(0,0,0,${R() * .08})`; c.fillRect(R() * W, R() * H, 2, 1); }
    })),
    huella: memo(() => canvasTex(256, 256, (c, W, H) => {
      c.fillStyle = '#ecd3ae'; c.fillRect(0, 0, W, H);
      const R = rng(102);
      for (let i = 0; i < 3000; i++) { c.fillStyle = `rgba(${R() < .5 ? '120,80,40' : '255,255,255'},${R() * .08})`; c.fillRect(R() * W, R() * H, 2, 2); }
      const almo = (x, y, rx, ry) => {
        c.fillStyle = '#cf9f6c'; c.beginPath(); c.ellipse(x, y, rx, ry, 0, 0, TAU); c.fill();
        c.setLineDash([7, 6]); c.strokeStyle = '#7d4f2c'; c.lineWidth = 3;
        c.beginPath(); c.ellipse(x, y, rx - 7, ry - 7, 0, 0, TAU); c.stroke(); c.setLineDash([]);
      };
      almo(W * .5, H * .62, W * .25, H * .2);
      almo(W * .25, H * .3, W * .095, H * .105); almo(W * .5, H * .21, W * .095, H * .105); almo(W * .75, H * .3, W * .095, H * .105);
      c.setLineDash([9, 7]); c.strokeStyle = '#a77a4f'; c.lineWidth = 3; c.beginPath(); c.arc(W / 2, H / 2, W * .46, 0, TAU); c.stroke();
    })),
  };
  const OSO = { pelo: '#a8774b', claro: '#e6c9a1' };
  // Brazo: centro y rotación (la mano queda en el extremo -Y de la cápsula)
  const brazo = s => M(s * .27, .43, .1, -.75, 0, s * .62);

  let osoBase = null, osoCapas = null;
  function geoOso() {
    if (osoBase) return osoBase;
    const partes = [], k = 9;   // densidad de fibras por unidad de superficie
    // su/sv: tamaño real de la pieza para que las fibras tengan la misma densidad en todo el cuerpo · largo: largo del pelo
    const parte = (geo, color, m, su, sv, largo = 1) => {
      const g = geo.clone();
      paint(g, color);
      const uv = g.attributes.uv;
      for (let i = 0; i < uv.count; i++) uv.setXY(i, uv.getX(i) * su * k, uv.getY(i) * sv * k);
      g.setAttribute('largo', new THREE.BufferAttribute(new Float32Array(uv.count).fill(largo), 1));
      g.applyMatrix4(m);
      partes.push(g);
    };
    const esf = new THREE.SphereGeometry(1, 40, 28);
    const torso = new THREE.LatheGeometry([[.001, .02], [.16, 0], [.26, .05], [.31, .16], [.31, .29], [.27, .41], [.2, .5], [.12, .56], [.001, .6]].map(([r, y]) => V2(r, y)), 56);
    parte(torso, OSO.pelo, M(0, 0, 0, 0, 0, 0, 1, 1, .86), TAU * .3, .8);
    parte(esf, OSO.claro, M(0, .28, .2, -.14, 0, 0, .19, .21, .1), TAU * .2, Math.PI * .22, .55);
    parte(esf, OSO.pelo, M(0, .79, .02, 0, 0, 0, .25, .23, .225), TAU * .24, Math.PI * .24, .8);
    for (const s of [-1, 1]) parte(esf, OSO.pelo, M(s * .11, .725, .1, 0, 0, 0, .1, .085, .085), TAU * .09, Math.PI * .09, .75);
    parte(esf, OSO.claro, M(0, .725, .17, .15, 0, 0, .115, .085, .095), TAU * .1, Math.PI * .1, .3);
    for (const s of [-1, 1]) {
      parte(esf, OSO.pelo, M(s * .185, .965, -.005, 0, 0, s * .3, .09, .085, .05), TAU * .09, Math.PI * .09, .8);
      parte(new THREE.CapsuleGeometry(.068, .2, 10, 24), OSO.pelo, brazo(s), TAU * .068, .34);
      parte(new THREE.CapsuleGeometry(.085, .13, 10, 24), OSO.pelo, M(s * .15, .12, .16, Math.PI / 2 - .12, s * .12, 0), TAU * .085, .3);
      parte(esf, OSO.pelo, M(s * .16, .115, .3, 0, 0, 0, .095, .1, .075), TAU * .095, Math.PI * .095, .9);
    }
    return (osoBase = mergeGeometries(partes));
  }
  function capasOso() {
    if (osoCapas) return osoCapas;
    const base = geoOso(), pos = base.attributes.position, nor = base.attributes.normal, lar = base.attributes.largo;
    const N = 14, largo = .03;
    osoCapas = [];
    for (let k = 1; k <= N; k++) {
      const t = k / N, p = new Float32Array(pos.count * 3);
      for (let i = 0; i < pos.count; i++) {
        const f = largo * t * lar.getX(i);
        p[i * 3] = pos.getX(i) + nor.getX(i) * f;
        p[i * 3 + 1] = pos.getY(i) + nor.getY(i) * f - f * .4 * t;   // el pelo cae un poco
        p[i * 3 + 2] = pos.getZ(i) + nor.getZ(i) * f;
      }
      const g = new THREE.BufferGeometry();
      g.setIndex(base.index);
      g.setAttribute('position', new THREE.BufferAttribute(p, 3));
      for (const a of ['normal', 'uv', 'color']) g.setAttribute(a, base.attributes[a]);
      const mat = new THREE.MeshStandardMaterial({
        vertexColors: true, color: new THREE.Color().setScalar(.5 + .62 * t), roughness: 1,
        alphaMap: TEX_OSO.pelusa(), alphaTest: .14 + .78 * t, alphaToCoverage: true,
      });
      osoCapas.push({ g, mat });
    }
    return osoCapas;
  }

  let paw = null;
  function buildOsito(n, hexListon) {
    const g = new THREE.Group(), base = geoOso(), capas = capasOso();
    const piel = new THREE.MeshStandardMaterial({ vertexColors: true, color: new THREE.Color().setScalar(.45), roughness: 1 });
    const fieltro = new THREE.MeshStandardMaterial({ color: '#dcb589', map: TEX_OSO.fieltro(), roughness: 1 });
    const huella = new THREE.MeshStandardMaterial({ map: TEX_OSO.huella(), roughness: .95 });
    const ojo = new THREE.MeshPhysicalMaterial({ color: '#0d0907', roughness: .03, clearcoat: 1, clearcoatRoughness: .02 });
    const nariz = new THREE.MeshPhysicalMaterial({ color: '#2b1912', roughness: .28, clearcoat: .8, clearcoatRoughness: .15 });
    const hilo = new THREE.MeshStandardMaterial({ color: '#3a2218', roughness: .9 });
    const brillo = new THREE.MeshBasicMaterial({ color: '#ffffff' });
    const esf = new THREE.SphereGeometry(1, 28, 20);
    // Planta del pie: media esfera con la textura de huella proyectada de frente
    const planta = new THREE.SphereGeometry(1, 36, 12, 0, TAU, 0, Math.PI / 2);
    { const p = planta.attributes.position, uv = planta.attributes.uv; for (let i = 0; i < p.count; i++) uv.setXY(i, p.getX(i) * .5 + .5, -p.getZ(i) * .5 + .5); }
    const cinta = materialListon('saten', hexListon);
    for (let i = 0; i < n; i++) {
      const oso = new THREE.Group();
      const cuerpo = new THREE.Mesh(base, piel); cuerpo.castShadow = cuerpo.receiveShadow = true; cuerpo.userData.shared = true; oso.add(cuerpo);
      for (const c of capas) { const m = new THREE.Mesh(c.g, c.mat); m.receiveShadow = true; m.userData.shared = true; m.userData.sinSombra = true; oso.add(m); }
      const D = (geo, mat, m) => { const x = new THREE.Mesh(geo, mat); x.applyMatrix4(m); oso.add(x); return x; };
      // Ojos de botón, nariz y boca bordada
      for (const s of [-1, 1]) {
        D(esf, ojo, M(s * .083, .835, .234, 0, 0, 0, .029, .029, .022));
        D(esf, brillo, M(s * .083 + .009, .846, .254, 0, 0, 0, .0065));
      }
      D(esf, nariz, M(0, .75, .274, .25, 0, 0, .047, .031, .03));
      const puntada = pts => D(new THREE.TubeGeometry(new THREE.CatmullRomCurve3(pts.map(p => V3(...p))), 16, .0037, 5), hilo, new THREE.Matrix4());
      puntada([[0, .724, .285], [0, .7, .285]]);
      for (const s of [-1, 1]) puntada([[0, .7, .285], [s * .019, .688, .281], [s * .04, .698, .272]]);
      for (const s of [-1, 1]) {
        D(esf, fieltro, M(s * .182, .962, .03, 0, 0, s * .3, .058, .055, .018));                  // interior de la oreja
        D(esf, fieltro, mul(brazo(s), M(0, -.176, .008, 0, 0, 0, .056, .026, .056)));             // almohadilla de la mano
        D(planta, huella, M(s * .16, .115, .382, Math.PI / 2, 0, 0, .072, .02, .078));             // planta del pie
      }
      // Listón al cuello con chongo (color del listón elegido)
      const c = [], sd = [], a = [];
      for (let k = 0; k <= 56; k++) { const f = k / 56 * TAU; c.push(V3(Math.sin(f) * .125, .575 - Math.cos(f) * .012, Math.cos(f) * .115)); sd.push(V3(0, 1, 0)); a.push(.05); }
      oso.add(new THREE.Mesh(cintaGeo({ c, s: sd, a }), cinta));
      const chongo = crearChongo('clasico', cinta, .4, .16); chongo.position.set(0, .565, .135); chongo.rotation.x = -.1; oso.add(chongo);
      if (i === 0) {
        paw = new THREE.Object3D();
        paw.position.copy(V3(0, -.2, 0).applyMatrix4(brazo(1)));
        oso.add(paw);
      }
      oso.position.x = (i - (n - 1) / 2) * .66; oso.rotation.y = (i - (n - 1) / 2) * -.3;
      g.add(oso);
    }
    g.scale.setScalar(1.1);
    shadowAll(g);
    g.traverse(m => { if (m.userData.sinSombra) m.castShadow = false; });
    return { g, r: .5 };
  }

  /* ---------- Globo metálico de corazón: inflado como almohada, con arrugas y costura sellada ---------- */
  let globoGeo = null;
  function geoGlobo() {
    if (globoGeo) return globoGeo;
    const N = 168, RINGS = 32, D = .17, c = V2(0, .02);
    const borde = heartShape().getSpacedPoints(N).slice(0, N);
    const pos = [], uv = [], idx = [];
    for (const lado of [1, -1]) {
      const off = pos.length / 3;
      for (let i = 0; i <= RINGS; i++) {
        const t = i / RINGS;
        for (let j = 0; j < N; j++) {
          const e = borde[j], x = c.x + (e.x - c.x) * t, y = c.y + (e.y - c.y) * t, a = j / N;
          let z = D * Math.pow(Math.max(0, 1 - Math.pow(t, 2.6)), .6);
          z *= 1 - .1 * smoothstep(.5, 1, t) * (.5 + .5 * Math.sin(a * TAU * 38 + lado));     // pliegues que llegan a la costura
          z += .006 * Math.sin(a * TAU * 9 + t * 7 + lado * 2) * smoothstep(.25, .85, t);       // arrugas suaves del foil
          pos.push(x, y, z * lado); uv.push(x + .5, y + .5);
        }
      }
      for (let i = 0; i < RINGS; i++) for (let j = 0; j < N; j++) {
        const A = off + i * N + j, B = off + i * N + (j + 1) % N, Cc = A + N, Dd = B + N;
        if (lado > 0) idx.push(A, Cc, B, B, Cc, Dd); else idx.push(A, B, Cc, B, Dd, Cc);
      }
    }
    // Costura sellada: banda plana y prensada alrededor del corazón
    const off = pos.length / 3;
    for (let j = 0; j < N; j++) {
      const p = borde[j], q = borde[(j + 1) % N], o = borde[(j + N - 1) % N];
      const tx = q.x - o.x, ty = q.y - o.y, l = Math.hypot(tx, ty) || 1, w = .024;
      pos.push(p.x, p.y, 0, p.x + ty / l * w, p.y - tx / l * w, (j % 2 ? 1 : -1) * .0025);
      uv.push(p.x + .5, p.y + .5, p.x + .5, p.y + .5);
    }
    for (let j = 0; j < N; j++) { const a = off + j * 2, b = a + 1, c2 = off + ((j + 1) % N) * 2, d = c2 + 1; idx.push(a, b, c2, c2, b, d); }
    const geo = new THREE.BufferGeometry();
    geo.setAttribute('position', new THREE.Float32BufferAttribute(pos, 3));
    geo.setAttribute('uv', new THREE.Float32BufferAttribute(uv, 2));
    geo.setIndex(idx);
    geo.computeVertexNormals();
    geo.scale(.95, .95, .95);
    return (globoGeo = geo);
  }
  const cintaGloboMat = new THREE.MeshStandardMaterial({ color: '#e6e6ec', metalness: .75, roughness: .26, side: THREE.DoubleSide });
  function foilMat(hex) {
    return new THREE.MeshPhysicalMaterial({ color: hex, metalness: 1, roughness: .2, clearcoat: .6, clearcoatRoughness: .1, bumpMap: TEX.arrugas(), bumpScale: .45, side: THREE.DoubleSide, envMapIntensity: 1.4 });
  }
  function buildGlobo(hex, k = 0) {
    const g = new THREE.Group(), foil = foilMat(hex ?? '#d81b45');
    const cuerpo = new THREE.Mesh(geoGlobo(), foil); cuerpo.userData.shared = true; g.add(cuerpo);
    const punta = -.5 * .95;
    const valvula = new THREE.Mesh(new THREE.CylinderGeometry(.013, .03, .1, 16).scale(1, 1, .35), foil); valvula.position.y = punta - .035; g.add(valvula);
    const nudo = new THREE.Mesh(new THREE.TorusGeometry(.011, .0055, 8, 18), cintaGloboMat); nudo.rotation.x = Math.PI / 2; nudo.position.y = punta - .078; g.add(nudo);
    g.userData.tipY = punta - .082;
    g.scale.setScalar(1 - k * .07);
    return shadowAll(g, true, false);
  }
  // Cinta rizada: espiral bajo el globo y luego cae suave hasta la pesa o la mano del osito
  function cintaRizada(a, b, t, fase) {
    const pts = [], lados = [], anchos = [];
    const dir = b.clone().sub(a), largo = dir.length(); dir.normalize();
    const u = new THREE.Vector3().crossVectors(dir, ZZ); if (u.lengthSq() < 1e-4) u.set(1, 0, 0); u.normalize();
    const w = new THREE.Vector3().crossVectors(dir, u).normalize();
    const rizo = Math.min(.5, largo * .3), vueltas = 4.5, nR = 72;
    for (let i = 0; i <= nR; i++) {
      const s = i / nR, ang = s * vueltas * TAU + fase, rr = .036 * Math.sin(Math.PI * Math.min(1, s * 1.1));
      pts.push(a.clone().addScaledVector(dir, rizo * s).addScaledVector(u, Math.cos(ang) * rr).addScaledVector(w, Math.sin(ang) * rr));
      lados.push(dir.clone()); anchos.push(.016);
    }
    const ini = pts.at(-1), medio = ini.clone().lerp(b, .5).add(V3(.1 + Math.sin(t * .8 + fase) * .05, 0, .05));
    const curva = new THREE.CatmullRomCurve3([ini, medio, b]);
    for (let i = 1; i <= 36; i++) {
      const p = curva.getPoint(i / 36), T = curva.getTangent(i / 36);
      const L = new THREE.Vector3().crossVectors(T, ZZ); if (L.lengthSq() < 1e-4) L.set(1, 0, 0);
      pts.push(p); lados.push(L.normalize()); anchos.push(.014);
    }
    return cintaGeo({ c: pts, s: lados, a: anchos });
  }

  /* ---------- Botella de vino: vidrio verde, vino adentro, cápsula de aluminio y etiquetas ---------- */
  // Etiqueta frontal con el nombre del insumo (BD). Devuelve el color y el mapa de partes metálicas (dorado)
  function etiquetaVinoTex(nombre) {
    const clave = `vino|${nombre}`;
    if (texCache[clave]) return texCache[clave];
    const W = 1024, H = 760;
    const dibujar = metal => canvasTex(W, H, c => {
      const R = rng(201), oro = metal ? '#ffffff' : '#c49a3c';
      if (metal) { c.fillStyle = '#000'; c.fillRect(0, 0, W, H); }
      else {
        c.fillStyle = '#f2e8d2'; c.fillRect(0, 0, W, H);
        for (let i = 0; i < 6000; i++) { c.fillStyle = `rgba(${R() < .5 ? '120,95,60' : '255,255,255'},${R() * .07})`; c.fillRect(R() * W, R() * H, 2, 2); }
        const g = c.createRadialGradient(W / 2, H / 2, H * .25, W / 2, H / 2, W * .72);
        g.addColorStop(0, 'rgba(0,0,0,0)'); g.addColorStop(1, 'rgba(110,75,30,.22)');
        c.fillStyle = g; c.fillRect(0, 0, W, H);
      }
      // Marcos dorados con esquinas
      c.strokeStyle = oro; c.lineWidth = 12; c.strokeRect(34, 34, W - 68, H - 68);
      c.lineWidth = 3; c.strokeRect(58, 58, W - 116, H - 116);
      c.fillStyle = oro;
      for (const [x, y] of [[58, 58], [W - 58, 58], [58, H - 58], [W - 58, H - 58]]) { c.save(); c.translate(x, y); c.rotate(Math.PI / 4); c.fillRect(-11, -11, 22, 22); c.restore(); }
      // Racimo de uvas con hojas y zarcillo
      const cx = W / 2, cy = H * .29;
      c.strokeStyle = oro; c.lineWidth = 5;
      c.beginPath(); c.moveTo(cx + 6, cy - 78); c.bezierCurveTo(cx + 40, cy - 120, cx + 110, cy - 96, cx + 92, cy - 64); c.bezierCurveTo(cx + 80, cy - 44, cx + 58, cy - 60, cx + 70, cy - 74); c.stroke();
      if (!metal) {
        for (const s of [-1, 1]) {
          c.save(); c.translate(cx + s * 62, cy - 62); c.rotate(s * .5);
          c.fillStyle = '#5d6a33';
          c.beginPath();
          for (let k = 0; k <= 5; k++) { const a = -Math.PI / 2 + (k - 2.5) * .55, r = k % 2 ? 46 : 34; c.lineTo(Math.cos(a) * r, Math.sin(a) * r + 30); }
          c.lineTo(0, 34); c.closePath(); c.fill();
          c.strokeStyle = 'rgba(255,240,200,.45)'; c.lineWidth = 2; c.beginPath(); c.moveTo(0, 34); c.lineTo(0, -10); c.stroke();
          c.restore();
        }
        const uvas = [[0, -40], [-24, -36], [24, -36], [-36, -12], [-12, -12], [12, -12], [36, -12], [-24, 12], [0, 12], [24, 12], [-12, 36], [12, 36], [0, 58]];
        for (const [x, y] of uvas) {
          const g = c.createRadialGradient(cx + x - 6, cy + y - 7, 2, cx + x, cy + y, 17);
          g.addColorStop(0, '#a04a6e'); g.addColorStop(.45, '#5a1432'); g.addColorStop(1, '#2c0718');
          c.fillStyle = g; c.beginPath(); c.arc(cx + x, cy + y, 16, 0, TAU); c.fill();
        }
      }
      // Nombre del insumo
      if (!metal) {
        c.fillStyle = '#5a0f1f'; c.textAlign = 'center'; c.textBaseline = 'middle';
        const palabras = String(nombre).toUpperCase().split(/\s+/), lineas = [''];
        let tam = 74;
        c.font = `600 ${tam}px Georgia, "Times New Roman", serif`;
        for (const p of palabras) { const prueba = lineas.at(-1) ? `${lineas.at(-1)} ${p}` : p; if (c.measureText(prueba).width > W * .74 && lineas.at(-1)) lineas.push(p); else lineas[lineas.length - 1] = prueba; }
        while (tam > 34 && (lineas.length * tam * 1.15 > H * .26 || lineas.some(l => c.measureText(l).width > W * .76))) { tam -= 3; c.font = `600 ${tam}px Georgia, "Times New Roman", serif`; }
        lineas.slice(0, 3).forEach((l, i, arr) => c.fillText(l, W / 2, H * .62 + (i - (arr.length - 1) / 2) * tam * 1.15));
      }
      // Filete dorado con rombo
      c.fillStyle = oro;
      c.fillRect(W * .28, H * .8, W * .18, 4); c.fillRect(W * .54, H * .8, W * .18, 4);
      c.save(); c.translate(W / 2, H * .8 + 2); c.rotate(Math.PI / 4); c.fillRect(-9, -9, 18, 18); c.restore();
    }, { srgb: !metal });
    return (texCache[clave] = { mapa: dibujar(false), metal: dibujar(true) });
  }
  const contraetiquetaTex = memo(() => canvasTex(512, 300, (c, W, H) => {
    c.fillStyle = '#f2e8d2'; c.fillRect(0, 0, W, H);
    const R = rng(203);
    c.strokeStyle = '#c49a3c'; c.lineWidth = 4; c.strokeRect(14, 14, W - 28, H - 28);
    c.fillStyle = 'rgba(70,40,30,.55)';
    for (let i = 0; i < 9; i++) { const y = 40 + i * 20, w = (W - 120) * (i === 8 ? .5 : .82 + R() * .18); c.fillRect((W - w) / 2, y, w, 5); }
    c.fillStyle = '#2a2a2a';
    for (let x = W - 150, k = 0; x < W - 40; x += 3 + (k++ % 3)) c.fillRect(x, H - 80, 1 + (k % 2), 50);
  }));

  const PERFIL_BOTELLA = [[.0005, .052], [.05, .036], [.1, .012], [.124, 0], [.134, .01], [.137, .036], [.137, .6], [.134, .648], [.124, .69], [.104, .735], [.08, .775], [.06, .815], [.05, .855], [.0465, .9], [.0455, 1.0], [.05, 1.006], [.0525, 1.018], [.0525, 1.036], [.048, 1.046]];
  function buildVino(n, nombre, hexListon) {
    const g = new THREE.Group();
    const ext = new THREE.SplineCurve(PERFIL_BOTELLA.map(([r, y]) => V2(r, y))).getSpacedPoints(110);
    const radioBotella = radioEn(ext);
    const interior = ext.filter(p => p.y > .07 && p.y < 1.04).map(p => V2(Math.max(.002, p.x - .007), p.y)).reverse();
    const geoVidrio = new THREE.LatheGeometry([...ext, V2(.04, 1.046), ...interior, V2(.0005, .068)], 80);
    const nivel = .9, llenado = interior.filter(p => p.y < nivel && p.y > .1).map(p => V2(p.x - .002, p.y)).reverse();
    const geoVino = new THREE.LatheGeometry([V2(.0005, .074), V2(.06, .076), V2(.125, .08), ...llenado, V2(radioBotella(nivel) - .009, nivel), V2(.0005, nivel)], 64);
    const geoCapsula = new THREE.LatheGeometry([V2(.0005, 1.06), V2(.042, 1.06), V2(.0545, 1.052), V2(.0566, 1.036), V2(.0566, 1.012), V2(.0525, 1.0), V2(.0505, .95), V2(.0505, .885), V2(.054, .872)], 64);
    const collar = ext.filter(p => p.y > .785 && p.y < .84).map(p => V2(p.x + .0018, p.y));
    const geoCollar = new THREE.LatheGeometry(collar, 64);

    const vidrio = new THREE.MeshPhysicalMaterial({ color: '#ffffff', transmission: 1, roughness: .04, ior: 1.52, thickness: .1, attenuationColor: C('#1f5a2a'), attenuationDistance: .15, clearcoat: 1, clearcoatRoughness: .03, specularIntensity: 1 });
    const vino = new THREE.MeshPhysicalMaterial({ color: '#3d0812', roughness: .08, clearcoat: .4 });
    const foil = new THREE.MeshPhysicalMaterial({ color: '#6b0d1d', metalness: .9, roughness: .3, bumpMap: TEX.arrugas(), bumpScale: .35, clearcoat: .5, clearcoatRoughness: .2 });
    const oro = new THREE.MeshStandardMaterial({ color: '#cfa64a', metalness: .95, roughness: .28, side: THREE.DoubleSide });
    const et = etiquetaVinoTex(nombre);
    const etiqueta = new THREE.MeshStandardMaterial({ map: et.mapa, metalnessMap: et.metal, metalness: 1, roughness: .5 });
    const contra = new THREE.MeshStandardMaterial({ map: contraetiquetaTex(), roughness: .8 });
    const cinta = materialListon('saten', hexListon);

    for (let i = 0; i < n; i++) {
      const b = new THREE.Group();
      const botella = new THREE.Mesh(geoVidrio, vidrio); botella.castShadow = true;
      b.add(botella, new THREE.Mesh(geoVino, vino), new THREE.Mesh(geoCapsula, foil), new THREE.Mesh(geoCollar, oro));
      const anillo = (y, r, t, mat) => { const m = new THREE.Mesh(new THREE.TorusGeometry(r, t, 8, 64).rotateX(Math.PI / 2), mat); m.position.y = y; b.add(m); };
      anillo(1.0, .0512, .0024, oro); anillo(1.06, .028, .0026, foil); anillo(.812, radioBotella(.812) + .0035, .0018, foil);
      const front = new THREE.Mesh(new THREE.CylinderGeometry(.1386, .1386, .32, 80, 1, true, -Math.PI * .46, Math.PI * .92), etiqueta); front.position.y = .36;
      const atras = new THREE.Mesh(new THREE.CylinderGeometry(.1386, .1386, .16, 48, 1, true, Math.PI * .72, Math.PI * .56), contra); atras.position.y = .34;
      b.add(front, atras);
      // Listón con chongo en el cuello (color del listón elegido)
      const c = [], sd = [], a = [];
      for (let k = 0; k <= 40; k++) { const f = k / 40 * TAU, r = radioBotella(.862) + .004; c.push(V3(Math.sin(f) * r, .862, Math.cos(f) * r)); sd.push(V3(0, 1, 0)); a.push(.032); }
      b.add(new THREE.Mesh(cintaGeo({ c, s: sd, a }), cinta));
      const chongo = crearChongo('clasico', cinta, .34, .4); chongo.position.set(0, .862, radioBotella(.862) + .014); b.add(chongo);
      b.position.x = (i - (n - 1) / 2) * .34; b.scale.setScalar(1.15);
      g.add(b);
    }
    shadowAll(g);
    return { g, r: .32 + (n - 1) * .17 };
  }

  function buildRegalo(n, hex) {
    const g = new THREE.Group(), col = hex ?? '#C4455A';
    const papel = new THREE.MeshPhysicalMaterial({ map: papelRegaloTex(col), roughness: .55, clearcoat: .3 });
    const cinta = materialListon('saten', luz(col) > .75 ? '#C4455A' : '#F7F4EE');
    let y = 0;
    for (let i = 0; i < n; i++) {
      const s = 1 - i * .18, w = .44 * s, h = .32 * s;
      const caja = new THREE.Mesh(new RoundedBoxGeometry(w, h, w, 3, .02), papel); caja.position.y = y + h / 2;
      const c1 = new THREE.Mesh(new THREE.BoxGeometry(w + .006, h + .006, .06 * s), cinta); c1.position.y = y + h / 2;
      const c2 = new THREE.Mesh(new THREE.BoxGeometry(.06 * s, h + .006, w + .006), cinta); c2.position.y = y + h / 2;
      const ch = crearChongo('clasico', cinta, .45 * s, .12); ch.rotation.x = -Math.PI / 2 + .5; ch.position.y = y + h + .015;
      const caja2 = new THREE.Group(); caja2.add(caja, c1, c2, ch); caja2.rotation.y = i * .5;
      g.add(caja2); y += h;
    }
    return { g: shadowAll(g), r: .4 };
  }

  function buildMariposa(hex) {
    const g = new THREE.Group(), tex = alaTex(hex ?? '#E8A33D');
    const mat = new THREE.MeshStandardMaterial({ map: tex, alphaTest: .4, side: THREE.DoubleSide, roughness: .6 });
    const alaGeo = new THREE.PlaneGeometry(.16, .16).translate(.08, 0, 0);
    const der = new THREE.Mesh(alaGeo, mat), izq = new THREE.Mesh(alaGeo, mat);
    izq.scale.x = -1;
    const pivD = new THREE.Group(), pivI = new THREE.Group(); pivD.add(der); pivI.add(izq);
    const cuerpo = new THREE.Mesh(new THREE.CapsuleGeometry(.007, .07, 3, 6), new THREE.MeshStandardMaterial({ color: '#2c2420', roughness: .7 }));
    g.add(pivD, pivI, cuerpo);
    g.userData.alas = [pivD, pivI];
    g.rotation.x = -Math.PI / 2;
    const r = new THREE.Group(); r.add(g); r.userData = g.userData;
    return shadowAll(r, true, false);
  }

  function buildPerlas() {
    const g = new THREE.Group(), R = rng(77);
    for (let k = 0; k < 3; k++) {
      const fin = V3((R() - .5) * .14, .14 + R() * .08, (R() - .5) * .14);
      const curva = new THREE.QuadraticBezierCurve3(V3(0, 0, 0), V3(fin.x * .2, fin.y * .6, fin.z * .2), fin);
      const alambre = new THREE.Mesh(new THREE.TubeGeometry(curva, 10, .0025, 4), MAT.alambre);
      const perla = new THREE.Mesh(new THREE.SphereGeometry(.024 + R() * .01, 20, 14), MAT.perla); perla.position.copy(fin);
      g.add(alambre, perla);
    }
    return shadowAll(g, true, false);
  }

  const extras = new Map();       // id del insumo → { tipo, n, root, slot, ... }
  const SLOT_PREF = { osito: [-.85], chocolates: [.85], vino: [2.3], regalo: [-2.3, 3.14, 1.6, -1.6, 2.75, -2.75] };
  const SLOTS = [.85, -.85, 2.3, -2.3, 3.14, 1.6, -1.6, 2.75, -2.75, .2, -.2];
  // Pesa de los globos: bolsita de foil dorado con el borde fruncido
  const weight = new THREE.Group();
  {
    const pesa = foilMat('#d8b04a');
    const cuerpo = new THREE.Mesh(new THREE.SphereGeometry(.075, 32, 20).scale(1, .72, 1), pesa); cuerpo.position.y = .054;
    const cuello = new THREE.Mesh(new THREE.CylinderGeometry(.014, .04, .045, 18), pesa); cuello.position.y = .11;
    const volado = new THREE.CylinderGeometry(.05, .014, .05, 24, 1, true), vp = volado.attributes.position;
    for (let i = 0; i < vp.count; i++) { const a = Math.atan2(vp.getZ(i), vp.getX(i)), r = Math.hypot(vp.getX(i), vp.getZ(i)) * (1 + .18 * Math.sin(a * 12) * (vp.getY(i) > 0 ? 1 : 0)); vp.setX(i, Math.cos(a) * r); vp.setZ(i, Math.sin(a) * r); }
    volado.computeVertexNormals();
    const fr = new THREE.Mesh(volado, pesa); fr.position.y = .155;
    weight.add(cuerpo, cuello, fr, sombraContacto(.16));
    shadowAll(weight, true, true);
  }
  weight.visible = false; world.add(weight);
  const hilos = new THREE.Group(); world.add(hilos);

  function anilloComplementos() { return Math.max((VI?.pieR ?? .5) + .85, 1.4); }
  const nGlobos = () => [...extras.values()].filter(e => e.tipo === 'globo').reduce((t, e) => t + e.n, 0);
  const baseGlobos = () => Math.max(2.3, (domo?.top ?? VI?.H ?? 1.5) * .9);
  function alturaGlobos() { const n = nGlobos(); return n ? baseGlobos() + (n - 1) * .32 + .45 : 0; }

  function syncExtras() {
    const quiero = new Map();
    for (const [id, n] of Object.entries(estado.comps)) if (n > 0 && INS[id]) quiero.set(Number(id), n);
    for (const [id, e] of extras) {
      if (!quiero.has(id) || quiero.get(id) !== e.n || ((e.tipo === 'osito' || e.tipo === 'vino') && e.hex !== F.liston().hex)) {
        const root = e.root;
        if (root) pop(root, 0, .25, () => { world.remove(root); disposeTree(root); });
        if (e.extra) e.extra.forEach(o => { world.remove(o); disposeTree(o); });
        extras.delete(id);
      }
    }
    const usados = new Set([...extras.values()].map(e => e.slot).filter(s => s !== undefined));
    for (const [id, n] of quiero) {
      if (extras.has(id)) continue;
      const ins = INS[id], tipo = ins.extra, e = { tipo, n };
      if (tipo === 'lazo') { extras.set(id, e); continue; }
      if (tipo === 'globo') {
        e.globos = Array.from({ length: n }, (_, i) => { const b = popRoot(buildGlobo(ins.colorHex, i)); world.add(b); pop(b, 1, .6); b.userData.i = i; return b; });
        e.root = null; e.extra = e.globos;
      } else if (tipo === 'mariposa') {
        e.extra = Array.from({ length: n }, () => { const m = buildMariposa(ins.colorHex); world.add(m); return m; });
      } else if (tipo === 'perlas') {
        e.extra = Array.from({ length: n }, () => { const m = buildPerlas(); world.add(m); return m; });
      } else {
        const hex = F.liston().hex;
        const { g, r } = tipo === 'chocolates' ? buildChocolates(n) : tipo === 'osito' ? buildOsito(n, hex) : tipo === 'vino' ? buildVino(n, ins.nombre, hex) : buildRegalo(n, ins.colorHex);
        g.add(sombraContacto(r * 1.6));
        e.hex = hex;
        const pref = [...(SLOT_PREF[tipo] ?? []), ...SLOTS];
        e.slot = pref.find(s => !usados.has(s)) ?? 0; usados.add(e.slot);
        e.root = popRoot(g);
        const rr = anilloComplementos();
        e.root.position.set(Math.sin(e.slot) * rr, 0, Math.cos(e.slot) * rr);
        e.root.children[0].rotation.y = e.slot + Math.PI + (tipo === 'osito' ? 0 : .3);
        if (tipo === 'osito' || tipo === 'chocolates') e.root.children[0].rotation.y = e.slot * .4;
        // El osito y el vino miran hacia el frente del podio
        if (tipo === 'osito' || tipo === 'vino') { const p = e.root.position; e.root.children[0].rotation.y = Math.atan2(-p.x, 4.5 - p.z); }
        world.add(e.root); pop(e.root, 1, .6);
      }
      extras.set(id, e);
    }
    colocarDecoracion();
  }

  // Mariposas, perlas y globos se acomodan sobre el arreglo actual
  function colocarDecoracion() {
    const act = [...stems.values()].filter(s => s.target > 0 && s.Pt).sort((a, b) => b.Pt.y - a.Pt.y);
    let k = 0;
    const rr = anilloComplementos();
    for (const e of extras.values()) {
      if (e.root && e.slot !== undefined) e.root.userData.destino = V3(Math.sin(e.slot) * rr, 0, Math.cos(e.slot) * rr);
      if (e.tipo === 'mariposa' || e.tipo === 'perlas') {
        e.extra.forEach((m, i) => {
          const s = act.length ? act[(k++ * 3 + 1) % act.length] : null;
          m.visible = !!s;
          if (!s) return;
          const n = s.Dt.clone().normalize();
          m.position.copy(s.Pt).addScaledVector(n, e.tipo === 'mariposa' ? .3 : .04);
          if (e.tipo === 'mariposa') { m.rotation.set(0, i * 1.7, 0); m.userData.fase = i * 1.3; }
          else m.quaternion.copy(basisQuat(n));
        });
      }
    }
  }

  /* ================= Tarjeta de dedicatoria ================= */
  const tarjetaTex = new THREE.CanvasTexture(F.tarjeta.canvas);
  tarjetaTex.colorSpace = THREE.SRGBColorSpace;
  tarjetaTex.anisotropy = Math.min(16, renderer.capabilities.getMaxAnisotropy());
  const TW = .66, TH = TW * F.tarjeta.canvas.height / F.tarjeta.canvas.width;
  const papelMat = new THREE.MeshStandardMaterial({ color: '#fbf8f2', roughness: .85 });
  const tarjetaMesh = new THREE.Mesh(new THREE.BoxGeometry(TW, TH, .008), [papelMat, papelMat, papelMat, papelMat,
    new THREE.MeshStandardMaterial({ map: tarjetaTex, roughness: .75 }), new THREE.MeshStandardMaterial({ map: TEX.papel(), color: '#f6f0e6', roughness: .85 })]);
  tarjetaMesh.castShadow = true; tarjetaMesh.receiveShadow = true;
  const pinza = new THREE.Group();
  for (const sd of [-1, 0, 1]) { const d = new THREE.Mesh(new THREE.BoxGeometry(.012, .07, .012), MAT.acrilico); d.position.set(sd * .02, -TH / 2 + .02, sd ? .006 : -.006); pinza.add(d); }
  const tarjetaGrupo = new THREE.Group(); tarjetaGrupo.add(tarjetaMesh, pinza);
  const tarjetaRoot = popRoot(tarjetaGrupo); world.add(tarjetaRoot);
  const varilla = new THREE.Mesh(new THREE.CylinderGeometry(.006, .006, 1, 8), MAT.acrilico); world.add(varilla);
  let tarjetaVisible = false;
  bus.addEventListener('tarjeta', () => { tarjetaTex.needsUpdate = true; });

  function colocarTarjeta() {
    if (!VI) return;
    // A un costado del frente y a la altura del borde del arreglo, para no tapar las flores
    const phi = .95, hueco = domo ? domo.edgeY - VI.H : 9;
    let rc, yc;
    if (hueco > TH + .3) { rc = VI.mouthR + .24; yc = VI.H + .14 + TH / 2; }
    else { rc = Math.max(domo.R * .92 + .16, VI.mouthR + .24); yc = Math.max(domo.edgeY - TH * .15, VI.H + TH * .5); }
    const pos = V3(Math.sin(phi) * rc, yc, Math.cos(phi) * rc);
    const normal = V3(Math.sin(phi * .55), .38, Math.cos(phi * .55)).normalize();
    tarjetaRoot.position.copy(pos);
    tarjetaRoot.quaternion.copy(faceQuat(normal, UP));
    const abajo = pos.clone().add(V3(0, -TH / 2 + .01, 0).applyQuaternion(tarjetaRoot.quaternion));
    const desde = V3(Math.sin(phi) * VI.mouthR * .3, VI.esRamo ? VI.ramo.yTie + .1 : VI.H - .08, Math.cos(phi) * VI.mouthR * .3);
    const dir = abajo.clone().sub(desde);
    varilla.position.copy(desde).addScaledVector(dir, .5);
    varilla.quaternion.setFromUnitVectors(UP, dir.clone().normalize());
    varilla.scale.set(1, dir.length(), 1);
  }
  function syncTarjeta() {
    const on = !!estado.tarjeta.activa;
    if (on !== tarjetaVisible) { tarjetaVisible = on; pop(tarjetaRoot, on ? 1 : 0, on ? .6 : .25); }
    varilla.visible = on;
    colocarTarjeta();
  }

  /* ================= Pétalos caídos (detalle) ================= */
  const caidos = new THREE.Group(); world.add(caidos);
  let caidosColor = '';
  function syncCaidos() {
    const c = {};
    for (const s of estado.stems) { const i = INS[s.id]; if (i?.def && !i.def.follaje) c[i.def.color] = (c[i.def.color] || 0) + 1; }
    const color = Object.entries(c).sort((a, b) => b[1] - a[1])[0]?.[0] ?? '';
    const clave = `${color}|${VI?.clave}`;
    if (clave === caidosColor) return;
    caidosColor = clave;
    caidos.children.forEach(m => m.geometry.dispose()); caidos.clear();
    if (!color || !VI) return;
    const R = rng(91);
    for (let i = 0; i < 3; i++) {
      const g = petalo({ w: .15, h: .14, cup: .9, bend: .12, curl: .35, edge: .3, prof: PROF.round, shade: .7, color: tono(color, { l: .92 }), segW: 8, segH: 8, seed: i + 5 });
      const m = new THREE.Mesh(g, MAT.petalo); m.castShadow = m.receiveShadow = true;
      const a = .25 + i * .32 + R() * .2, r = VI.pieR + .35 + R() * .4;
      m.position.set(Math.sin(a) * r, .03, Math.cos(a) * r);
      m.rotation.set(-Math.PI / 2 - .15, R() * TAU, 0, 'YXZ');
      caidos.add(m);
    }
  }

  /* ================= Base actual y acomodo del arreglo ================= */
  let vaseRoot = null;
  function setVase() {
    const base = INS[estado.base];
    if (!base) return false;
    const forma = base.forma, { R, H } = medidas(base, forma), hex = /^#[0-9A-Fa-f]{6}$/.test(base.color_hex ?? '') ? base.color_hex : null;
    const clave = `${forma}|${R.toFixed(3)}|${H.toFixed(3)}|${hex}`;
    if (VI && VI.clave === clave) return false;
    if (vaseRoot) { const old = vaseRoot; pop(old, 0, .22, () => { world.remove(old); disposeTree(old); }); }
    const mats = vaseMats(forma, hex);
    const b = forma === 'caja' ? buildCaja(R, H, mats) : forma === 'canasta' ? buildCanasta(R, H, mats) : forma === 'centro' ? buildCentro(R, H, mats) : forma === 'ramo' ? buildRamo(R, H, mats) : buildJarron(R, H, mats);
    shadowAll(b.group, forma !== 'jarron', true);
    b.group.traverse(c => { if (c.isMesh && c.material?.transparent) c.castShadow = false; });
    VI = { ...b.info, ...DOMO[forma], forma, clave, esRamo: forma === 'ramo' };
    VI.liston = anclaListon(forma, VI);
    sombraBase.scale.setScalar(VI.pieR * 1.9);
    vaseRoot = popRoot(b.group); world.add(vaseRoot); pop(vaseRoot, 1, .6);
    return true;
  }

  function relayout() {
    if (!VI) return;
    const act = [...stems.values()].filter(s => s.target > 0);
    const N = act.length;
    if (!N) { domo = null; return; }
    act.sort((a, b) => (a.orden - b.orden) || (a.uid - b.uid));
    const A = act.reduce((t, s) => t + s.area, 0) * 1.1;
    const alfa = Math.min(1.25, (.32 + .085 * Math.sqrt(N)) * VI.abre);
    const S = Math.max(.42, Math.sqrt(A / (TAU * (1 - Math.cos(alfa)))));
    const sx = VI.spread, sy = VI.aplanar;
    let cy = VI.H + VI.borde - S * Math.cos(alfa) * sy;
    const top0 = cy + S * sy, minTop = VI.H + VI.alto;
    if (top0 < minTop) cy += minTop - top0;
    act.forEach((s, i) => {
      const t = N === 1 ? 0 : (i + .5) / N, cosT = 1 - (1 - Math.cos(alfa)) * t, th = Math.acos(cosT), ph = i * GOLD + .6;
      const sn = Math.sin(th), c = Math.cos(ph), z = Math.sin(ph), f = sn / Math.sin(alfa);
      const P = V3(S * sn * c * sx, cy + S * cosT * sy, S * sn * z * sx);
      const D = V3(sn * c / sx, cosT / sy, sn * z / sx).normalize();
      P.addScaledVector(D, (s.asp.alza || 0)).add(s.jit);
      D.add(V3(c, 0, z).multiplyScalar(s.asp.cara || 0)).normalize();
      let B, C2;
      if (VI.esRamo) {
        B = V3(c * .025 * f, VI.ramo.yTie, z * .025 * f);
        C2 = V3(c * VI.mouthR * .45 * f, VI.ramo.yTie + (VI.H - VI.ramo.yTie) * .6, z * VI.mouthR * .45 * f);
      } else {
        const rb = VI.baseR * .55;
        B = V3(-c * rb * f, VI.fondoY, -z * rb * f);
        C2 = V3(c * VI.mouthR * .55 * f, VI.H * .96, z * VI.mouthR * .55 * f);
      }
      s.setTarget(B, C2, P, D);
    });
    domo = { R: S * Math.sin(alfa) * sx, top: cy + S * sy, edgeY: cy + S * Math.cos(alfa) * sy };
    if (VI.esRamo) armarHaz(act);
  }

  // Tallos visibles bajo el amarre del ramo, cruzados en espiral como un ramo atado a mano
  function armarHaz(act) {
    const { haz, yTie } = VI.ramo, partes = [];
    act.forEach((s, i) => {
      const a = i * GOLD, f = Math.sqrt((i + .5) / act.length);
      const arriba = V3(Math.cos(a) * .03 * f, yTie, Math.sin(a) * .03 * f), abajo = V3(-Math.cos(a + .6) * .12 * f, .01, -Math.sin(a + .6) * .12 * f);
      const d = arriba.clone().sub(abajo), cil = new THREE.CylinderGeometry(.014, .014, d.length(), 6, 1);
      partes.push({ geo: cil, m: Mq(abajo.clone().addScaledVector(d, .5), new THREE.Quaternion().setFromUnitVectors(UP, d.normalize())) });
    });
    haz.geometry.dispose();
    haz.geometry = partes.length ? bake(partes) : new THREE.BufferGeometry();
  }

  function syncStems(initial) {
    const want = new Set(estado.stems.map(s => s.uid));
    for (const [, s] of stems) if (!want.has(s.uid) && s.target > 0) { s.target = 0; s.dirty = true; }
    let k = 0;
    for (const st of estado.stems) {
      if (!stems.has(st.uid) && INS[st.id]?.def) stems.set(st.uid, new Stem(INS[st.id].def, st.uid, initial ? .35 + (k++) * (REDUCED ? 0 : .06) : 0));
    }
    // Con muchos tallos se apagan las sombras de los tallos (rendimiento)
    const muchos = stems.size > 90;
    for (const s of stems.values()) s.tube.castShadow = !muchos;
    relayout();
  }

  function syncAll(initial) {
    const cambioBase = setVase();
    syncStems(initial);
    syncListon(cambioBase);
    syncExtras();
    syncTarjeta();
    syncCaidos();
    ajustarEncuadre(initial);
  }

  /* ================= Cámara: encuadre, vuelo y tarjeta ================= */
  const ELEV = THREE.MathUtils.degToRad(12);
  let homeD = 9, encuadreT = 0, vistaTarjeta = false, ultimaInteraccion = -10;
  function medirEncuadre(aspect) {
    const top = Math.max((domo?.top ?? 0) + .4, (VI?.H ?? 1.5) + .35, alturaGlobos() + .5);
    const ancho = Math.max((domo?.R ?? 0) + .3, anilloComplementos() + .55, 2.2);
    const tv = Math.tan(THREE.MathUtils.degToRad(camera.fov / 2));
    const prof = domo?.R ?? 0;   // lo más cercano a la cámara se ve más grande: se compensa con la profundidad del domo
    return { top, ancho, y: top * .46, d: clamp(Math.max((top * .56 + .25) / tv + prof * .6, ancho / (tv * aspect) + prof * .85), 5.5, 80) };
  }
  function calcularEncuadre() {
    const { top, ancho, y, d } = medirEncuadre(camera.aspect);
    TARGET.set(0, y, 0);
    controls.maxDistance = Math.max(24, d * 2);
    // Sombras que cubren todo el arreglo
    const ext = Math.max(ancho, top * .7) + .6;
    Object.assign(key.shadow.camera, { left: -ext, right: ext, top: ext + top * .3, bottom: -ext });
    key.shadow.camera.far = 30 + ext * 2;
    key.shadow.camera.updateProjectionMatrix();
    return d;
  }
  const homePos = (d = homeD) => V3(0, TARGET.y + Math.sin(ELEV) * d, Math.cos(ELEV) * d);
  function ajustarEncuadre(initial) {
    const yAntes = TARGET.y, d = calcularEncuadre();
    const cambio = Math.abs(d - homeD) / homeD + Math.abs(TARGET.y - yAntes) / 2;
    homeD = d;
    if (!initial && !vistaTarjeta && cambio > .05 && clock.elapsedTime - ultimaInteraccion > 3) {
      const actual = new THREE.Spherical().setFromVector3(camera.position.clone().sub(controls.target));
      const nuevo = V3().setFromSphericalCoords(d, actual.phi, actual.theta).add(TARGET);
      flyTo(nuevo, TARGET, 1.1);
    }
  }

  let camTw = null;
  function flyTo(pos, target = TARGET, dur = .9) {
    const t0 = controls.target.clone(), t1 = target.clone();
    const s0 = new THREE.Spherical().setFromVector3(camera.position.clone().sub(t0));
    const s1 = new THREE.Spherical().setFromVector3(pos.clone().sub(t1));
    let dT = s1.theta - s0.theta; dT = ((dT + Math.PI) % TAU + TAU) % TAU - Math.PI;
    camTw = { s0, s1, dT, t0, t1, t: 0, dur: REDUCED ? .01 : dur };
  }
  controls.addEventListener('start', () => { camTw = null; ultimaInteraccion = clock.elapsedTime; document.getElementById('crPista').classList.add('cr-oculta'); });

  function verTarjeta() {
    if (!estado.tarjeta.activa || !VI) return;
    tarjetaRoot.updateMatrixWorld(true);
    const centro = tarjetaMesh.getWorldPosition(V3()), normal = V3(0, 0, 1).applyQuaternion(tarjetaMesh.getWorldQuaternion(new THREE.Quaternion()));
    vistaTarjeta = true; controls.autoRotate = false;
    const tv = Math.tan(THREE.MathUtils.degToRad(camera.fov / 2));
    const d = Math.max(TH * .75 / tv, TW * .7 / (tv * camera.aspect));
    flyTo(centro.clone().addScaledVector(normal, d), centro, 1.0);
  }
  function home() {
    vistaTarjeta = false; controls.autoRotate = autoGiro;
    homeD = calcularEncuadre();
    flyTo(homePos());
  }

  // Tocar la tarjeta en la escena: se acerca la cámara y se enfoca el mensaje en el panel
  const ray = new THREE.Raycaster(), ptr = V2(0, 0);
  let down = null;
  const tocaTarjeta = (e) => {
    if (!tarjetaVisible) return false;
    const r = canvas.getBoundingClientRect();
    ptr.set(((e.clientX - r.left) / r.width) * 2 - 1, -((e.clientY - r.top) / r.height) * 2 + 1);
    ray.setFromCamera(ptr, camera);
    return ray.intersectObject(tarjetaMesh, false).length > 0;
  };
  canvas.addEventListener('pointerdown', e => { down = { x: e.clientX, y: e.clientY, t: performance.now() }; });
  canvas.addEventListener('pointerup', e => {
    if (!down) return;
    const quieto = Math.hypot(e.clientX - down.x, e.clientY - down.y) < 6 && performance.now() - down.t < 500;
    down = null;
    if (quieto && tocaTarjeta(e)) { verTarjeta(); F.enfocarTarjeta(); }
  });
  let hoverT = 0;
  canvas.addEventListener('pointermove', e => {
    if (e.buttons || performance.now() - hoverT < 60) return;
    hoverT = performance.now();
    canvas.style.cursor = tocaTarjeta(e) ? 'pointer' : '';
  });

  function resize() {
    const r = stageEl.getBoundingClientRect(), w = Math.max(1, Math.round(r.width)), h = Math.max(1, Math.round(r.height));
    renderer.setSize(w, h, false); camera.aspect = w / h; camera.updateProjectionMatrix();
  }
  let sized = false;
  new ResizeObserver(() => {
    resize();
    homeD = calcularEncuadre();
    if (!sized) { sized = true; camera.position.copy(homePos(homeD * 1.35)).add(V3(0, .6, 0)); controls.target.copy(TARGET); flyTo(homePos(), TARGET, 1.6); }
  }).observe(stageEl);
  resize();

  /* ================= Bucle ================= */
  const clock = new THREE.Clock(); let first = true;
  const _a = V3(), _b = V3();
  function animateExtras(t, dt) {
    hilos.children.forEach(m => m.geometry.dispose()); hilos.clear();
    let globos = [];
    for (const e of extras.values()) {
      if (e.root?.userData.destino) e.root.position.lerp(e.root.userData.destino, 1 - Math.exp(-dt * 5));
      if (e.tipo === 'globo') globos = globos.concat(e.globos);
      if (e.tipo === 'mariposa') e.extra.forEach(m => { const f = Math.sin(t * 9 + m.userData.fase) * .5 + .45; m.userData.alas[0].rotation.y = -f; m.userData.alas[1].rotation.y = f; });
    }
    const oso = [...extras.values()].find(e => e.tipo === 'osito');
    const osoOn = !!(oso?.root && oso.root.visible && oso.root.scale.x > .5 && paw);
    const ancla = V3(-1.15, 0, -.95), topY = baseGlobos();
    weight.visible = !osoOn && globos.some(b => b.scale.x > .2);
    weight.position.set(ancla.x, 0, ancla.z);
    if (osoOn) { oso.root.updateMatrixWorld(true); paw.getWorldPosition(_b); } else _b.set(ancla.x, .17, ancla.z);
    globos.forEach(b => {
      const k = b.userData.i;
      b.position.set(ancla.x + (k - 1) * .46 + Math.sin(k * 2.1) * .1, topY + k * .34, ancla.z - k * .22);
      b.children[0].position.y = Math.sin(t * 1.3 + k) * .06;
      b.children[0].rotation.set(Math.sin(t * .9 + k) * .06, .2 + Math.sin(t * .5 + k * 1.7) * .25, Math.sin(t * 1.1 + k) * .07 + (k - 1) * .12);
      if (b.scale.x < .3) return;
      b.updateMatrixWorld(true);
      _a.set(0, b.children[0].userData.tipY, 0); b.children[0].localToWorld(_a);
      const m = new THREE.Mesh(cintaRizada(_a.clone(), _b.clone(), t, k * 1.9), cintaGloboMat); m.castShadow = true;
      hilos.add(m);
    });
  }

  renderer.setAnimationLoop(() => {
    const dt = Math.min(clock.getDelta(), 1 / 20), t = clock.elapsedTime;
    if (camTw) {
      camTw.t += dt; const x = easeInOut(clamp(camTw.t / camTw.dur));
      const s = new THREE.Spherical(lerp(camTw.s0.radius, camTw.s1.radius, x), lerp(camTw.s0.phi, camTw.s1.phi, x), camTw.s0.theta + camTw.dT * x);
      controls.target.lerpVectors(camTw.t0, camTw.t1, x);
      camera.position.setFromSpherical(s).add(controls.target);
      if (x >= 1) camTw = null;
    }
    controls.update(dt);
    for (const [uid, s] of stems) { s.update(dt); if (s.dead) { s.dispose(); stems.delete(uid); } }
    updateTweens(dt);
    animateExtras(t, dt);
    renderer.render(scene, camera);
    if (first) { first = false; F.ready(); }
  });

  syncAll(true);
  bus.addEventListener('cambio', () => syncAll(false));

  /* ================= Foto en alta resolución (PNG) ================= */
  async function snapshot({ ancho = 1800, aspecto = 4 / 3, tipo = 'image/png', calidad } = {}) {
    const previo = renderer.getSize(V2(0, 0)), pr = renderer.getPixelRatio();
    const W = Math.min(ancho, renderer.capabilities.maxTextureSize), H = Math.round(W / aspecto);
    const foto = camera.clone(), e = medirEncuadre(aspecto);
    const giro = new THREE.Spherical().setFromVector3(camera.position.clone().sub(controls.target)).theta;
    foto.aspect = aspecto;
    foto.position.setFromSphericalCoords(e.d, Math.PI / 2 - ELEV, giro).add(V3(0, e.y, 0));
    foto.lookAt(0, e.y, 0);
    foto.updateProjectionMatrix();
    try {
      renderer.setPixelRatio(1);
      renderer.setSize(W, H, false);
      renderer.render(scene, foto);
      const out = document.createElement('canvas'); out.width = W; out.height = H;
      const ctx = out.getContext('2d');
      ctx.save();
      ctx.translate(W * .5, H * .32); ctx.scale(1.1 * W, .85 * H);
      const g = ctx.createRadialGradient(0, 0, 0, 0, 0, 1); g.addColorStop(0, '#b9c7b3'); g.addColorStop(1, '#7d9478');
      ctx.fillStyle = g; ctx.fillRect(-2, -2, 4, 4);
      ctx.restore();
      ctx.drawImage(renderer.domElement, 0, 0, W, H);
      return await new Promise(res => out.toBlob(res, tipo, calidad));
    } catch {
      return null;
    } finally {
      renderer.setPixelRatio(pr);
      renderer.setSize(previo.x, previo.y, false);
      renderer.render(scene, camera);
    }
  }

  window.Floral3D = {
    snapshot,
    home,
    verTarjeta,
    setAutoRotate(on) { autoGiro = on; if (!vistaTarjeta) controls.autoRotate = on; },
    camara() {
      const r = v => v.toArray().map(n => Math.round(n * 1000) / 1000);
      return { posicion: r(camera.position), objetivo: r(controls.target) };
    },
  };
}
if (window.Floral?.listo) arrancar();
else window.addEventListener('floral:listo', arrancar, { once: true });
