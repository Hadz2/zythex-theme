// The Emerald Vault: a case whose doors open and five vials rise from a velvet insert.
// Exposes window.ZXVault.start(container, {base, onReady}) and returns {stop}.
import {
  WebGLRenderer, Scene, PerspectiveCamera, Group, Mesh, MeshPhysicalMaterial, MeshStandardMaterial, MeshBasicMaterial,
  PlaneGeometry, BoxGeometry, CanvasTexture, TextureLoader, SRGBColorSpace, PMREMGenerator, Color, Points, BufferGeometry,
  Float32BufferAttribute, PointsMaterial, AdditiveBlending, ACESFilmicToneMapping, Vector3, DirectionalLight, AmbientLight, MathUtils
} from 'three';
import { RoundedBoxGeometry } from 'three/examples/jsm/geometries/RoundedBoxGeometry.js';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';
import { gsap } from 'gsap';

const EM = 0x0c6a4b, EM_DK = 0x063626, VEL = 0x0a2f22;

function doorTexture(side, icon) {
  // one canvas per door; the word sits near the seam so the closed doors read "Zythex | Labs"
  const c = document.createElement('canvas'); c.width = 1024; c.height = 512;
  const x = c.getContext('2d'); x.textBaseline = 'middle';
  const fs = 190, y = 262;
  const g = x.createLinearGradient(0, 170, 0, 360); g.addColorStop(0, '#ffffff'); g.addColorStop(.6, '#eff5fd'); g.addColorStop(1, '#d2def4');
  const put = (dx, dy, fill) => {
    x.fillStyle = fill;
    if (side < 0) {
      x.font = `600 ${fs}px Switzer, "Helvetica Neue", Arial, sans-serif`;
      const w = x.measureText('Zythex').width, right = 1024 - 46;
      x.fillText('Zythex', right - w + dx, y + dy);
    } else {
      x.font = `500 ${fs}px Switzer, "Helvetica Neue", Arial, sans-serif`;
      x.fillStyle = fill === g ? '#AAC6FD' : fill; // "Labs" in brand green, like the wordmark
      x.fillText('Labs', 46 + dx, y + dy);
    }
  };
  put(0, 5, 'rgba(10,18,34,.45)'); put(0, 0, g);
  const tx = new CanvasTexture(c); tx.colorSpace = SRGBColorSpace; tx.anisotropy = 4; return tx;
}

function glowTexture(inner, outer) {
  const c = document.createElement('canvas'); c.width = c.height = 128;
  const x = c.getContext('2d'); const g = x.createRadialGradient(64, 64, 0, 64, 64, 64);
  g.addColorStop(0, inner); g.addColorStop(1, outer); x.fillStyle = g; x.fillRect(0, 0, 128, 128);
  const t = new CanvasTexture(c); t.colorSpace = SRGBColorSpace; return t;
}

function crystalTexture() {
  const c = document.createElement('canvas'); c.width = c.height = 64; const x = c.getContext('2d');
  x.translate(32, 32); x.rotate(Math.PI / 4);
  const g = x.createLinearGradient(-14, -14, 14, 14); g.addColorStop(0, 'rgba(230,238,254,1)'); g.addColorStop(.5, 'rgba(103,150,248,.95)'); g.addColorStop(1, 'rgba(42,72,137,.0)');
  x.fillStyle = g; x.fillRect(-11, -11, 22, 22);
  const t = new CanvasTexture(c); t.colorSpace = SRGBColorSpace; return t;
}

export function start(el, opt = {}) {
  const base = opt.base || '';
  let renderer;
  try { renderer = new WebGLRenderer({ antialias: true, alpha: true, powerPreference: 'high-performance' }); }
  catch (e) { return null; }
  if (!renderer.getContext()) return null;
  const dpr = Math.min(window.devicePixelRatio || 1, 2);
  renderer.setPixelRatio(dpr);
  renderer.toneMapping = ACESFilmicToneMapping; renderer.toneMappingExposure = 1.05;
  renderer.outputColorSpace = SRGBColorSpace;
  el.appendChild(renderer.domElement);
  const scene = new Scene();
  const pm = new PMREMGenerator(renderer);
  scene.environment = pm.fromScene(new RoomEnvironment(), 0.04).texture;
  const cam = new PerspectiveCamera(30, 1, 0.1, 100);
  scene.add(new AmbientLight(0xffffff, 0.35));
  const key = new DirectionalLight(0xffffff, 1.6); key.position.set(3, 6, 8); scene.add(key);
  const rim = new DirectionalLight(0xbfffe6, 0.8); rim.position.set(-6, 3, -2); scene.add(rim);

  // --- case
  const W = 5.2, H = 2.7, D = 1.0, T = 0.14;
  const caseG = new Group(); scene.add(caseG);
  const metal = new MeshPhysicalMaterial({ color: EM, metalness: 0.82, roughness: 0.22, clearcoat: 1, clearcoatRoughness: 0.08, envMapIntensity: 1.6 });
  const metalDk = new MeshPhysicalMaterial({ color: EM_DK, metalness: 0.7, roughness: 0.35, clearcoat: .6 });
  const velvet = new MeshPhysicalMaterial({ color: VEL, roughness: 1, metalness: 0, sheen: 1, sheenRoughness: 0.55, sheenColor: new Color(0x2f7d5f) });
  const slotM = new MeshStandardMaterial({ color: 0x03140d, roughness: 1 });
  // shell: back, sides, top, bottom
  const shell = [
    [W, H, T, 0, 0, -D / 2 + T / 2], [T, H, D, -W / 2 + T / 2, 0, 0], [T, H, D, W / 2 - T / 2, 0, 0],
    [W, T, D, 0, H / 2 - T / 2, 0], [W, T, D, 0, -H / 2 + T / 2, 0]
  ];
  shell.forEach(s => { const m = new Mesh(new RoundedBoxGeometry(s[0], s[1], s[2], 3, 0.05), metal); m.position.set(s[3], s[4], s[5]); caseG.add(m); });
  // velvet insert face + five slots
  const ins = new Mesh(new BoxGeometry(W - 2 * T, H - 2 * T, 0.3), velvet); ins.position.z = -D / 2 + T + 0.15; caseG.add(ins);
  const slotX = [-1.84, -0.92, 0, 0.92, 1.84];
  slotX.forEach(x => { const s = new Mesh(new RoundedBoxGeometry(0.78, 1.95, 0.06, 4, 0.12), slotM); s.position.set(x, -0.05, ins.position.z + 0.16); caseG.add(s); });
  // lip trim
  const lip = new Mesh(new RoundedBoxGeometry(W + 0.04, H + 0.04, 0.06, 3, 0.03), metalDk); lip.position.z = D / 2 - 0.02; lip.scale.set(1, 1, 1);
  // doors hinged at the outer edges, logo split across them
  const doors = [];
  [-1, 1].forEach(side => {
    const pivot = new Group(); pivot.position.set(side * W / 2, 0, D / 2 + 0.06); caseG.add(pivot);
    const dw = W / 2 - 0.01;
    const door = new Mesh(new RoundedBoxGeometry(dw, H, 0.12, 4, 0.05), metal);
    door.position.x = -side * dw / 2; pivot.add(door);
    // logo half on the front face
    const lt = doorTexture(side, side < 0 ? (opt.icon || null) : null);
    const lg = new Mesh(new PlaneGeometry(dw, dw / 2), new MeshBasicMaterial({ map: lt, transparent: true, toneMapped: false }));
    lg.position.set(-side * dw / 2, 0, 0.065); pivot.add(lg);
    // thin seam highlight on the inner edge
    const seam = new Mesh(new BoxGeometry(0.012, H * 0.96, 0.125), new MeshStandardMaterial({ color: 0x9fe3c4, metalness: 1, roughness: .2 }));
    seam.position.set(-side * (dw - 0.006), 0, 0); pivot.add(seam);
    doors.push({ pivot, side });
  });
  // soft contact shadow
  const sh = new Mesh(new PlaneGeometry(W * 1.6, 2.2), new MeshBasicMaterial({ map: glowTexture('rgba(24,33,50,.42)', 'rgba(24,33,50,0)'), transparent: true, depthWrite: false }));
  sh.rotation.x = -Math.PI / 2; sh.position.set(0, -H / 2 - 0.001, 0.4); caseG.add(sh);

  // --- vials (the supplied artwork, unchanged, on camera-facing cards)
  const loader = new TextureLoader();
  const vials = [];
  const VH = 1.86, VW = VH * 456 / 1024;
  slotX.forEach((x, i) => {
    const tex = loader.load(`${base}vault-v${i + 1}.webp`); tex.colorSpace = SRGBColorSpace; tex.anisotropy = 4;
    const m = new Mesh(new PlaneGeometry(VW, VH), new MeshBasicMaterial({ map: tex, transparent: true, toneMapped: false, depthWrite: false, opacity: 0.35 }));
    const g = new Group(); g.add(m);
    const rest = new Vector3(x, -0.05, ins.position.z + 0.2);
    g.position.copy(rest); caseG.add(g);
    const lift = new Vector3(x, 1.26, D / 2 - 0.12);
    // small shadow that follows each vial
    const vs = new Mesh(new PlaneGeometry(VW * 1.4, 0.5), new MeshBasicMaterial({ map: glowTexture('rgba(16,24,41,.35)', 'rgba(16,24,41,0)'), transparent: true, depthWrite: false, opacity: 0 }));
    vs.rotation.x = -Math.PI / 2; vs.position.set(lift.x, -H / 2 + 0.002, lift.z); caseG.add(vs);
    vials.push({ g, m, rest, lift, ph: i * 1.3, vs });
  });

  // --- emerald crystal particles
  const N = 90, pos = [];
  for (let i = 0; i < N; i++) pos.push(MathUtils.randFloatSpread(9), MathUtils.randFloat(-1.6, 2.8), MathUtils.randFloat(-1, 3));
  const pg = new BufferGeometry(); pg.setAttribute('position', new Float32BufferAttribute(pos, 3));
  const pts = new Points(pg, new PointsMaterial({ map: crystalTexture(), size: 0.07, transparent: true, opacity: 0, depthWrite: false, blending: AdditiveBlending, sizeAttenuation: true, toneMapped: false }));
  scene.add(pts);

  // --- camera path
  const look = new Vector3(0, 0.15, 0);
  function size() {
    const w = el.clientWidth || 1, h = el.clientHeight || 1;
    renderer.setSize(w, h, false); cam.aspect = w / h;
    // fit the open scene on narrow screens
    cam.fov = cam.aspect < 1.1 ? 42 : cam.aspect < 1.45 ? 35 : 31;
    cam.updateProjectionMatrix();
  }
  size(); window.addEventListener('resize', size);

  // --- looping sequence: open, rise, hold, sink, close, rest
  const camS = { x: 0, y: 0.8, z: 11.3, lx: 0, ly: 0.12 };
  const OPEN = 1.9;
  const tl = gsap.timeline({ repeat: -1, repeatDelay: 0.3, defaults: { ease: 'power3.inOut' }, onRepeat: () => { holding = false; } });
  tl.to(doors[0].pivot.rotation, { y: -OPEN, duration: 1 }, 0.2)
    .to(doors[1].pivot.rotation, { y: OPEN, duration: 1 }, 0.2)
    .to(pts.material, { opacity: 0.8, duration: 1 }, 0.5);
  const rise = [4, 3, 2, 1, 0];
  rise.forEach((i, k) => {
    const v = vials[i];
    tl.to(v.g.position, { y: v.lift.y, z: v.lift.z, duration: 0.9, ease: 'power3.out' }, 0.8 + k * 0.1)
      .to(v.m.material, { opacity: 1, duration: 0.6 }, 0.8 + k * 0.1);
  });
  tl.call(() => { holding = true; el.classList.add('up'); }, null, 1.6)
    .call(() => { holding = false; el.classList.remove('up'); }, null, 3.6);
  rise.slice().reverse().forEach((i, k) => {
    const v = vials[i];
    tl.to(v.g.position, { y: v.rest.y, z: v.rest.z, duration: 0.7, ease: 'power2.inOut' }, 3.7 + k * 0.06)
      .to(v.m.material, { opacity: 0.35, duration: 0.6 }, 3.8 + k * 0.06);
  });
  tl.to(doors[0].pivot.rotation, { y: 0, duration: 0.9 }, 4.3)
    .to(doors[1].pivot.rotation, { y: 0, duration: 0.9 }, 4.3)
    .to(pts.material, { opacity: 0, duration: 0.7 }, 4.4)
    .to({}, { duration: 0.3 }, 5.2);
  let holding = false;

  // --- render loop with idle float
  let raf = 0, t0 = performance.now(), running = true, first = true;
  const pp = pg.attributes.position;
  function frame(now) {
    if (!running) return;
    const t = (now - t0) / 1000;
    // subtle idle float while the vials are up, gentle sway of the whole case
    vials.forEach(v => { v.m.position.y = holding ? Math.sin(t * 1.1 + v.ph) * 0.045 : v.m.position.y * 0.9; });
    caseG.rotation.y = Math.sin(t * 0.3) * 0.05; caseG.rotation.x = 0.06 + Math.sin(t * 0.21) * 0.012;
    camS.x = Math.sin(t * 0.17) * 0.18;
    for (let i = 0; i < N; i++) { let y = pp.getY(i) + 0.0025; if (y > 2.8) y = -1.6; pp.setY(i, y); pp.setX(i, pp.getX(i) + Math.sin(t + i) * 0.0008); }
    pp.needsUpdate = true;
    vials.forEach(v => v.g.quaternion.copy(cam.quaternion).premultiply(caseG.quaternion.clone().invert())); // cards face the camera
    cam.position.set(camS.x, camS.y, camS.z); look.set(camS.lx, camS.ly, 0); cam.lookAt(look);
    renderer.render(scene, cam);
    if (first) { first = false; opt.onReady && opt.onReady(); }
    raf = requestAnimationFrame(frame);
  }
  raf = requestAnimationFrame(frame);
  const vis = () => { if (document.hidden) { running = false; cancelAnimationFrame(raf); tl.pause(); } else if (!running) { running = true; tl.resume(); raf = requestAnimationFrame(frame); } };
  document.addEventListener('visibilitychange', vis);

  return {
    stop() {
      running = false; cancelAnimationFrame(raf); tl.kill(); el.classList.remove('up'); window.removeEventListener('resize', size); document.removeEventListener('visibilitychange', vis);
      scene.traverse(o => { if (o.geometry) o.geometry.dispose(); if (o.material) { if (o.material.map) o.material.map.dispose(); o.material.dispose(); } });
      pm.dispose(); renderer.dispose(); renderer.forceContextLoss && renderer.forceContextLoss(); renderer.domElement.remove();
    }
  };
}
window.ZXVault = { start };
