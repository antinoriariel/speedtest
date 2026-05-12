# SpeedTest — KernelBros

A self-hosted network speed test running on PHP + vanilla JS.  
Tests **ping**, **download**, and **upload** directly from your browser against your own server.

---

## Features

| Feature | Detail |
|---|---|
| Ping | 8 samples, warmup round, top-2 outliers trimmed |
| Download | Streaming read — live gauge update while data transfers |
| Upload | 5 MB POST, incompressible payload |
| Gauge | Canvas-drawn semi-circular speedometer with GSAP-tweened needle |
| Animations | GSAP 3 — entry stagger, needle tween, number counter, button shimmer |
| Responsive | Works on desktop and mobile |

## Requirements

- PHP 7.4+  (tested on XAMPP)
- A modern browser (Chrome, Firefox, Edge, Safari)
- No composer packages or npm — everything is CDN or vanilla

## Setup

```bash
# Copy to your web root
cp -r speedtest/ /xampp/htdocs/speedtest

# Open in browser
http://localhost/speedtest/
```

## How it works

```
Browser                     PHP (index.php)
  |                               |
  |─── GET ?action=ping ─────────>|  returns "pong" (×8 for avg)
  |<─── "pong" ──────────────────|
  |                               |
  |─── GET ?action=download ─────>|  streams 20 MB in 64 KB chunks
  |<─── [chunked bytes] ─────────|  browser reads stream → live speed
  |                               |
  |─── POST ?action=upload ──────>|  sends 5 MB
  |<─── "OK 5242880" ────────────|  server echoes byte count
```

## Tech stack

- **Backend**: PHP (single file, no framework)
- **Animations**: [GSAP 3](https://gsap.com/) via CDN
- **Fonts**: Google Fonts — Orbitron + Inter
- **Gauge**: HTML5 Canvas (custom drawn)

## Accuracy notes

- Results reflect the speed between **your browser and the PHP server**, not your ISP speed.  
  To test WAN speed, deploy to a remote server.
- PHP output buffering must be off (the download endpoint calls `ob_end_clean()` automatically).
- Gzip compression is disabled on the download endpoint to prevent inflating results.

---

*KernelBros 2025*
