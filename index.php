<?php
// ── Ping endpoint ──────────────────────────────────────────────────────────
if (isset($_GET['action']) && $_GET['action'] === 'ping') {
    header('Content-Type: text/plain');
    header('Cache-Control: no-store, no-cache');
    echo 'pong';
    exit;
}

// ── Download endpoint (chunked streaming) ──────────────────────────────────
if (isset($_GET['action']) && $_GET['action'] === 'download') {
    $mb   = isset($_GET['size']) ? max(1, min((int)$_GET['size'], 200)) : 20;
    $size = $mb * 1024 * 1024;

    while (ob_get_level()) ob_end_clean();

    header('Content-Type: application/octet-stream');
    header('Content-Length: ' . $size);
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
    header('Content-Encoding: identity');

    // Incompressible 64 KB block
    $chunk = 65536;
    $block = '';
    for ($i = 0; $i < $chunk; $i++) $block .= chr($i % 256);

    $written = 0;
    while ($written < $size) {
        $toWrite = min($chunk, $size - $written);
        echo substr($block, 0, $toWrite);
        flush();
        $written += $toWrite;
    }
    exit;
}

// ── Upload endpoint ────────────────────────────────────────────────────────
if (isset($_GET['action']) && $_GET['action'] === 'upload') {
    $bytes = strlen(file_get_contents('php://input'));
    header('Content-Type: text/plain');
    header('Cache-Control: no-store');
    echo "OK $bytes";
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SpeedTest — AntinoriServer</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600&family=Orbitron:wght@400;700;900&display=swap" rel="stylesheet">
<style>
*, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }

:root {
  --bg:      #080c14;
  --surface: rgba(255,255,255,0.04);
  --border:  rgba(255,255,255,0.08);
  --cyan:    #00d4ff;
  --purple:  #7c3aed;
  --green:   #10b981;
  --amber:   #f59e0b;
  --red:     #ef4444;
  --text:    #e2e8f0;
  --muted:   #64748b;
}

body {
  font-family: 'Inter', sans-serif;
  background: var(--bg);
  color: var(--text);
  min-height: 100vh;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  overflow-x: hidden;
}

/* Ambient blobs */
.blob {
  position: fixed;
  border-radius: 50%;
  filter: blur(80px);
  pointer-events: none;
  z-index: 0;
  opacity: 0;
}
.blob-1 {
  width: 500px; height: 400px;
  left: -100px; top: -80px;
  background: radial-gradient(circle, rgba(0,212,255,0.18), transparent 70%);
  animation: blobFloat1 12s ease-in-out infinite alternate;
}
.blob-2 {
  width: 400px; height: 350px;
  right: -80px; bottom: -60px;
  background: radial-gradient(circle, rgba(124,58,237,0.18), transparent 70%);
  animation: blobFloat2 15s ease-in-out infinite alternate;
}

@keyframes blobFloat1 {
  from { transform: translate(0, 0) scale(1); }
  to   { transform: translate(40px, 30px) scale(1.1); }
}
@keyframes blobFloat2 {
  from { transform: translate(0, 0) scale(1); }
  to   { transform: translate(-30px, -40px) scale(1.08); }
}

/* ── Layout ─────────────────────────────────────────────────────────────── */
.container {
  position: relative;
  z-index: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 28px;
  padding: 48px 20px;
  width: 100%;
  max-width: 560px;
}

/* ── Header ─────────────────────────────────────────────────────────────── */
.logo {
  font-family: 'Orbitron', monospace;
  font-size: 2rem;
  font-weight: 900;
  letter-spacing: 3px;
  background: linear-gradient(135deg, var(--cyan), var(--purple));
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}
.tagline {
  margin-top: 6px;
  font-size: 0.72rem;
  color: var(--muted);
  letter-spacing: 5px;
  text-transform: uppercase;
  text-align: center;
}

/* ── Gauge ───────────────────────────────────────────────────────────────── */
.gauge-wrap {
  position: relative;
  width: 360px;
  height: 220px;
}
#gaugeCanvas { display: block; }

.gauge-phase {
  position: absolute;
  bottom: 4px;
  left: 50%;
  transform: translateX(-50%);
  font-family: 'Orbitron', monospace;
  font-size: 0.68rem;
  letter-spacing: 4px;
  color: var(--muted);
  text-transform: uppercase;
  white-space: nowrap;
  min-height: 1em;
}

/* ── Progress ────────────────────────────────────────────────────────────── */
.progress-track {
  width: 100%;
  height: 3px;
  background: rgba(255,255,255,0.06);
  border-radius: 2px;
  overflow: hidden;
}
.progress-fill {
  height: 100%;
  width: 0%;
  background: linear-gradient(90deg, var(--cyan), var(--purple));
  border-radius: 2px;
  transition: width 0.6s cubic-bezier(.4,0,.2,1);
}

/* ── Metric cards ────────────────────────────────────────────────────────── */
.metrics {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 14px;
  width: 100%;
}

.card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 18px;
  padding: 22px 12px 18px;
  text-align: center;
  backdrop-filter: blur(12px);
  -webkit-backdrop-filter: blur(12px);
  transition: border-color 0.35s, box-shadow 0.35s;
}
.card.active {
  border-color: rgba(0,212,255,0.45);
  box-shadow: 0 0 24px rgba(0,212,255,0.14), inset 0 0 16px rgba(0,212,255,0.04);
}
.card.done {
  border-color: rgba(16,185,129,0.3);
}

.card-icon {
  font-size: 1.4rem;
  line-height: 1;
  margin-bottom: 10px;
}
.card-label {
  font-size: 0.66rem;
  color: var(--muted);
  letter-spacing: 3px;
  text-transform: uppercase;
  margin-bottom: 10px;
}
.card-val {
  font-family: 'Orbitron', monospace;
  font-size: 1.45rem;
  font-weight: 700;
  color: var(--text);
  line-height: 1;
}
.card-unit {
  margin-top: 6px;
  font-size: 0.62rem;
  color: var(--muted);
  letter-spacing: 1px;
}

/* ── Button ──────────────────────────────────────────────────────────────── */
.btn {
  position: relative;
  padding: 15px 52px;
  font-family: 'Orbitron', monospace;
  font-size: 0.85rem;
  font-weight: 700;
  letter-spacing: 3px;
  text-transform: uppercase;
  color: #080c14;
  background: linear-gradient(135deg, var(--cyan), var(--purple));
  border: none;
  border-radius: 50px;
  cursor: pointer;
  overflow: hidden;
  transition: transform 0.2s, box-shadow 0.2s, opacity 0.2s;
}
.btn::after {
  content: '';
  position: absolute;
  top: 0; left: -110%;
  width: 80%; height: 100%;
  background: linear-gradient(90deg, transparent, rgba(255,255,255,0.28), transparent);
  transform: skewX(-20deg);
  transition: left 0.55s ease;
}
.btn:hover:not(:disabled)::after { left: 130%; }
.btn:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 10px 36px rgba(0,212,255,0.28);
}
.btn:active:not(:disabled) { transform: translateY(0); }
.btn:disabled { opacity: 0.55; cursor: not-allowed; }

/* ── Footer ──────────────────────────────────────────────────────────────── */
footer {
  font-size: 0.72rem;
  color: rgba(100,116,139,0.5);
  letter-spacing: 1px;
}

/* ── Ping pulse animation ────────────────────────────────────────────────── */
@keyframes pingPulse {
  0%,100% { box-shadow: 0 0 0 0 rgba(0,212,255,0.4); }
  50%      { box-shadow: 0 0 0 12px rgba(0,212,255,0); }
}
.card.pulsing { animation: pingPulse 1s ease-out infinite; }
</style>
</head>
<body>

<!-- Ambient background blobs -->
<div class="blob blob-1"></div>
<div class="blob blob-2"></div>

<div class="container" id="app">

  <header style="text-align:center">
    <div class="logo">Antinori</div>
    <div class="tagline">Speed Test</div>
  </header>

  <div class="gauge-wrap">
    <canvas id="gaugeCanvas" width="360" height="220"></canvas>
    <div class="gauge-phase" id="gaugePhase"></div>
  </div>

  <div class="progress-track">
    <div class="progress-fill" id="progressFill"></div>
  </div>

  <div class="metrics">
    <div class="card" id="card-ping">
      <div class="card-icon">📡</div>
      <div class="card-label">Ping</div>
      <div class="card-val" id="val-ping">—</div>
      <div class="card-unit">ms</div>
    </div>
    <div class="card" id="card-download">
      <div class="card-icon">⬇</div>
      <div class="card-label">Descarga</div>
      <div class="card-val" id="val-download">—</div>
      <div class="card-unit">Mbps</div>
    </div>
    <div class="card" id="card-upload">
      <div class="card-icon">⬆</div>
      <div class="card-label">Subida</div>
      <div class="card-val" id="val-upload">—</div>
      <div class="card-unit">Mbps</div>
    </div>
  </div>

  <button class="btn" id="btnStart">Iniciar Test</button>

  <footer>Antinori &copy; 2026</footer>
</div>

<!-- GSAP for smooth animations -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"
        integrity="sha512-7eHRwcbYkK4d9g/6tD/mhkf++eoTHwpNM9woBxtPUBWm67zeAfFC+HrdoE2GanKeocly/VxeLvIqwvCdk7qScg=="
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>

<script>
'use strict';

// ─────────────────────────────────────────────────────────────
// Gauge
// ─────────────────────────────────────────────────────────────
const canvas = document.getElementById('gaugeCanvas');
const ctx    = canvas.getContext('2d');
const W = 360, H = 220;
const cx = W / 2;          // 180
const cy = H - 14;         // 206  — center of the arc (bottom area)
const R  = 162;            // radius

const ANG_START = Math.PI;          // left  (0 Mbps)
const ANG_END   = 2 * Math.PI;     // right (maxSpeed)

let maxSpeed    = 100;
let gaugeSpeed  = 0;       // current displayed speed (tweened by GSAP)

function speedToAngle(spd) {
  return ANG_START + (Math.min(spd, maxSpeed) / maxSpeed) * Math.PI;
}

function drawGauge() {
  const spd = gaugeSpeed;
  ctx.clearRect(0, 0, W, H);

  // ── Track (background arc) ───────────────────────────────
  ctx.beginPath();
  ctx.arc(cx, cy, R, ANG_START, ANG_END);
  ctx.lineWidth  = 14;
  ctx.strokeStyle = 'rgba(255,255,255,0.06)';
  ctx.lineCap    = 'round';
  ctx.stroke();

  // ── Colored zone highlights (low opacity) ────────────────
  const zones = [
    { f: 0,    t: 0.33, color: '#10b981' },
    { f: 0.33, t: 0.66, color: '#f59e0b' },
    { f: 0.66, t: 1.00, color: '#ef4444' },
  ];
  zones.forEach(z => {
    ctx.beginPath();
    ctx.arc(cx, cy, R, ANG_START + z.f * Math.PI, ANG_START + z.t * Math.PI);
    ctx.lineWidth  = 14;
    ctx.strokeStyle = z.color + '28';
    ctx.lineCap    = 'butt';
    ctx.stroke();
  });

  // ── Progress arc ─────────────────────────────────────────
  if (spd > 0.05) {
    const angEnd = speedToAngle(spd);
    const grad   = ctx.createLinearGradient(cx - R, cy, cx + R, cy);
    grad.addColorStop(0, '#00d4ff');
    grad.addColorStop(1, '#7c3aed');

    ctx.save();
    ctx.shadowColor = '#00d4ff';
    ctx.shadowBlur  = 14;
    ctx.beginPath();
    ctx.arc(cx, cy, R, ANG_START, angEnd);
    ctx.lineWidth  = 14;
    ctx.strokeStyle = grad;
    ctx.lineCap    = 'round';
    ctx.stroke();
    ctx.restore();
  }

  // ── Tick marks & labels ───────────────────────────────────
  const steps = 10;
  for (let i = 0; i <= steps; i++) {
    const v      = (i / steps) * maxSpeed;
    const ang    = ANG_START + (i / steps) * Math.PI;
    const isMain = i % 2 === 0;
    const outerR = R - 3;
    const innerR = outerR - (isMain ? 20 : 10);

    ctx.beginPath();
    ctx.moveTo(cx + innerR * Math.cos(ang), cy + innerR * Math.sin(ang));
    ctx.lineTo(cx + outerR * Math.cos(ang), cy + outerR * Math.sin(ang));
    ctx.lineWidth  = isMain ? 2.5 : 1;
    ctx.strokeStyle = isMain ? 'rgba(255,255,255,0.45)' : 'rgba(255,255,255,0.18)';
    ctx.stroke();

    if (isMain) {
      const labelR = innerR - 14;
      ctx.fillStyle = 'rgba(255,255,255,0.5)';
      ctx.font      = '10px Inter, sans-serif';
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';
      ctx.fillText(Math.round(v), cx + labelR * Math.cos(ang), cy + labelR * Math.sin(ang));
    }
  }

  // ── Needle ───────────────────────────────────────────────
  const needleAng = speedToAngle(spd);
  const tipLen    = R - 28;
  const tailLen   = 18;

  ctx.save();
  ctx.shadowColor = '#00d4ff';
  ctx.shadowBlur  = 18;
  ctx.beginPath();
  ctx.moveTo(
    cx - tailLen * Math.cos(needleAng),
    cy - tailLen * Math.sin(needleAng)
  );
  ctx.lineTo(
    cx + tipLen * Math.cos(needleAng),
    cy + tipLen * Math.sin(needleAng)
  );
  ctx.lineWidth  = 2.5;
  ctx.strokeStyle = '#00d4ff';
  ctx.lineCap    = 'round';
  ctx.stroke();
  ctx.restore();

  // Center hub
  ctx.save();
  ctx.shadowColor = '#00d4ff';
  ctx.shadowBlur  = 20;
  ctx.beginPath();
  ctx.arc(cx, cy, 9, 0, Math.PI * 2);
  ctx.fillStyle = '#00d4ff';
  ctx.fill();
  ctx.restore();

  ctx.beginPath();
  ctx.arc(cx, cy, 4.5, 0, Math.PI * 2);
  ctx.fillStyle = '#fff';
  ctx.fill();

  // ── Digital readout ───────────────────────────────────────
  ctx.textAlign    = 'center';
  ctx.textBaseline = 'middle';

  ctx.fillStyle = '#e2e8f0';
  ctx.font      = 'bold 30px Orbitron, monospace';
  ctx.fillText(spd.toFixed(1), cx, cy - 62);

  ctx.fillStyle = 'rgba(100,116,139,0.8)';
  ctx.font      = '11px Inter, sans-serif';
  ctx.fillText('Mbps', cx, cy - 36);
}

// Tweened gauge object
const gaugeProxy = { speed: 0 };
let gaugeTween = null;

function animateGaugeTo(target, duration = 1.4) {
  return new Promise(resolve => {
    if (gaugeTween) gaugeTween.kill();
    gaugeTween = gsap.to(gaugeProxy, {
      speed: target,
      duration,
      ease: 'power3.out',
      onUpdate() {
        gaugeSpeed = gaugeProxy.speed;
        drawGauge();
      },
      onComplete: resolve,
    });
  });
}

// ─────────────────────────────────────────────────────────────
// UI helpers
// ─────────────────────────────────────────────────────────────
const progressFill = document.getElementById('progressFill');
const gaugePhase   = document.getElementById('gaugePhase');

function setProgress(pct) {
  progressFill.style.width = pct + '%';
}

function setPhase(text) {
  gaugePhase.textContent = text;
}

function setCardState(id, state /* 'idle'|'active'|'done' */) {
  const el = document.getElementById('card-' + id);
  el.classList.remove('active', 'done', 'pulsing');
  if (state === 'active') {
    el.classList.add('active');
    if (id === 'ping') el.classList.add('pulsing');
  }
  if (state === 'done') el.classList.add('done');
}

function setVal(id, text) {
  document.getElementById('val-' + id).textContent = text;
}

function animateNumber(id, target, decimals, dur = 0.9) {
  return new Promise(resolve => {
    const current = parseFloat(document.getElementById('val-' + id).textContent) || 0;
    const proxy   = { v: current };
    gsap.to(proxy, {
      v: target,
      duration: dur,
      ease: 'power2.out',
      onUpdate() { document.getElementById('val-' + id).textContent = proxy.v.toFixed(decimals); },
      onComplete: resolve,
    });
  });
}

// ─────────────────────────────────────────────────────────────
// Measurements
// ─────────────────────────────────────────────────────────────
async function measurePing(samples = 8) {
  const times = [];
  // warmup
  await fetch('?action=ping&r=' + Math.random(), { cache: 'no-store' });

  for (let i = 0; i < samples; i++) {
    const t0 = performance.now();
    await fetch('?action=ping&r=' + Math.random(), { cache: 'no-store' });
    times.push(performance.now() - t0);
  }

  times.sort((a, b) => a - b);
  // Trim top 2 outliers
  const trimmed = times.slice(0, samples - 2);
  return trimmed.reduce((s, v) => s + v, 0) / trimmed.length;
}

async function measureDownload() {
  const sizeMB = 50;
  const total  = sizeMB * 1024 * 1024;
  const url    = '?action=download&size=' + sizeMB + '&r=' + Math.random();
  const res    = await fetch(url, { cache: 'no-store' });
  const reader = res.body.getReader();

  let loaded     = 0;
  const t0       = performance.now();
  let lastRender = 0;
  const win      = []; // sliding window samples: [{t, b}]

  while (true) {
    const { done, value } = await reader.read();
    if (done) break;
    loaded += value.length;

    const now = performance.now();
    win.push({ t: now, b: loaded });
    // Keep only last 2 s of samples
    while (win.length > 1 && win[0].t < now - 2000) win.shift();

    if (now - lastRender > 100 && win.length >= 2) {
      lastRender = now;
      const wB  = win[win.length - 1].b - win[0].b;
      const wT  = (win[win.length - 1].t - win[0].t) / 1000;
      const spd = wT > 0.05 ? (wB * 8) / (wT * 1024 * 1024) : 0;

      // Auto-scale gauge in real time
      if (spd > maxSpeed * 0.8) maxSpeed = Math.ceil(spd * 1.8 / 10) * 10;

      gaugeProxy.speed = spd;
      gaugeSpeed       = spd;
      if (gaugeTween) gaugeTween.kill();
      drawGauge();
      setVal('download', spd.toFixed(1));
      setProgress(10 + (loaded / total) * 45); // 10 → 55 %
    }
  }

  const elapsed = (performance.now() - t0) / 1000;
  return (loaded * 8) / (elapsed * 1024 * 1024);
}

// XHR wrapper — only XHR exposes real-time upload progress events
function uploadRound(data, onProgress) {
  return new Promise((resolve, reject) => {
    const xhr = new XMLHttpRequest();
    const t0  = performance.now();

    xhr.upload.addEventListener('progress', e => {
      if (e.loaded < 131072) return; // skip first 128 KB (TCP slow-start noise)
      const elapsed = (performance.now() - t0) / 1000;
      if (elapsed < 0.15) return;
      const spd = (e.loaded * 8) / (elapsed * 1024 * 1024);
      onProgress(spd, e.loaded / e.total);
    });

    xhr.addEventListener('load', () => {
      const elapsed = (performance.now() - t0) / 1000;
      resolve((data.byteLength * 8) / (elapsed * 1024 * 1024));
    });
    xhr.addEventListener('error', reject);

    xhr.open('POST', '?action=upload&r=' + Math.random());
    xhr.send(data);
  });
}

async function measureUpload() {
  const sizeMB = 5;
  const size   = sizeMB * 1024 * 1024;
  const rounds = 3;

  // Semi-random data (resist compression)
  const data = new Uint8Array(size);
  for (let i = 0; i < size; i++) data[i] = i & 0xff;

  const results = [];

  for (let r = 0; r < rounds; r++) {
    const base = 55 + r * 15; // progress: 55, 70, 85

    const spd = await uploadRound(data, (speed, fraction) => {
      // Auto-scale if needed
      if (speed > maxSpeed * 0.8) maxSpeed = Math.ceil(speed * 1.8 / 10) * 10;

      gaugeProxy.speed = speed;
      gaugeSpeed       = speed;
      if (gaugeTween) gaugeTween.kill();
      drawGauge();
      setVal('upload', speed.toFixed(1));
      setProgress(base + fraction * 15);
    });

    results.push(spd);
  }

  // Discard slowest round (usually round 1 — TCP slow-start), average the rest
  results.sort((a, b) => a - b);
  const trimmed = results.length > 1 ? results.slice(1) : results;
  return trimmed.reduce((s, v) => s + v, 0) / trimmed.length;
}

// ─────────────────────────────────────────────────────────────
// Run test
// ─────────────────────────────────────────────────────────────
async function runTest() {
  const btn = document.getElementById('btnStart');
  btn.disabled = true;
  btn.textContent = 'Midiendo…';

  // Reset state
  ['ping', 'download', 'upload'].forEach(id => {
    setCardState(id, 'idle');
    setVal(id, '—');
  });
  gaugeProxy.speed = 0;
  gaugeSpeed = 0;
  drawGauge();
  setProgress(0);
  setPhase('');

  await new Promise(r => setTimeout(r, 200));

  // ── PING ──────────────────────────────────────────────────
  setPhase('PING');
  setCardState('ping', 'active');
  setVal('ping', '…');

  const ping = await measurePing();

  setCardState('ping', 'done');
  await animateNumber('ping', ping, 0);
  setProgress(10);

  await new Promise(r => setTimeout(r, 300));

  // ── DOWNLOAD ──────────────────────────────────────────────
  setPhase('DESCARGA');
  setCardState('download', 'active');
  setVal('download', '…');

  const down = await measureDownload();

  // Adapt maxSpeed if needed
  if (down > maxSpeed * 0.75) {
    maxSpeed = Math.ceil(down * 1.6 / 10) * 10;
  }

  gaugeProxy.speed = gaugeSpeed;
  await animateGaugeTo(down, 0.8);
  await animateNumber('download', down, 1);
  setCardState('download', 'done');
  setProgress(55);

  await new Promise(r => setTimeout(r, 400));
  await animateGaugeTo(0, 1.0);

  // ── UPLOAD ────────────────────────────────────────────────
  setPhase('SUBIDA');
  setCardState('upload', 'active');
  setVal('upload', '…');

  const up = await measureUpload();

  await animateGaugeTo(up);
  await animateNumber('upload', up, 1);
  setCardState('upload', 'done');
  setProgress(100);
  setPhase('COMPLETADO');

  // Celebration shimmer on button
  btn.disabled    = false;
  btn.textContent = 'Repetir Test';

  gsap.fromTo(btn,
    { boxShadow: '0 0 0px rgba(0,212,255,0)' },
    { boxShadow: '0 0 40px rgba(0,212,255,0.55)', duration: 0.5, yoyo: true, repeat: 5, ease: 'sine.inOut' }
  );
}

document.getElementById('btnStart').addEventListener('click', runTest);

// ─────────────────────────────────────────────────────────────
// Entry animations
// ─────────────────────────────────────────────────────────────
(function init() {
  // Make blobs visible
  gsap.to('.blob', { opacity: 1, duration: 2, stagger: 0.5 });

  // Stagger children into view
  const items = document.querySelectorAll('#app > *');
  gsap.set(items, { opacity: 0, y: 24 });
  gsap.to(items, {
    opacity: 1, y: 0,
    duration: 0.65,
    stagger: 0.1,
    ease: 'power2.out',
    delay: 0.15,
  });

  // Initial gauge draw
  drawGauge();
})();
</script>
</body>
</html>
