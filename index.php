<?php
// =====================================
// index.php - Speedtest PHP + JS con velocímetro mejorado
// =====================================

// Endpoint para datos de descarga
if (isset($_GET['action']) && $_GET['action'] === 'download') {
    $size = 10 * 1024 * 1024; // 10 MB
    header("Content-Type: application/octet-stream");
    header("Content-Length: $size");
    echo str_repeat("0", $size);
    exit;
}

// Endpoint para datos de subida
if (isset($_GET['action']) && $_GET['action'] === 'upload') {
    $bytes = strlen(file_get_contents("php://input"));
    header("Content-Type: text/plain");
    echo "OK $bytes";
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">


<title>Speedtest - KernelBros</title>
<style>
    body {
        font-family: Arial, sans-serif;
        background: #111;
        color: #eee;
        text-align: center;
        padding-top: 40px;
    }
    h1 { color: #00ffcc; }
    #gaugeCanvas { width: 350px; height: 250px; }
    .result { margin: 20px; font-size: 1.2em; }
    button {
        padding: 12px 25px;
        font-size: 1em;
        border: none;
        border-radius: 8px;
        background: #00ffcc;
        color: #111;
        cursor: pointer;
    }
    button:hover { background: #00ccaa; }
</style>
</head>
<body>
    <h1>🚀 Speedtest - KernelBros</h1>
    <canvas id="gaugeCanvas" width="350" height="250"></canvas>
    <div class="result" id="ping">Ping: -</div>
    <div class="result" id="download">Descarga: -</div>
    <div class="result" id="upload">Subida: -</div>
    <button onclick="runTest()">Iniciar Test</button>

<script>
// =================== Velocímetro ===================
let ctx = document.getElementById("gaugeCanvas").getContext("2d");
let maxSpeed = 50; // límite del dial

function drawGauge(speed, label="") {
    ctx.clearRect(0, 0, 350, 250);

    let centerX = 175, centerY = 200, radius = 120;

    // Fondo gris
    ctx.beginPath();
    ctx.arc(centerX, centerY, radius, Math.PI, 2*Math.PI);
    ctx.lineWidth = 15;
    ctx.strokeStyle = "#333";
    ctx.stroke();

    // Arco de progreso (hasta la velocidad actual)
    let angle = Math.PI + (Math.min(speed, maxSpeed) / maxSpeed) * Math.PI;
    ctx.beginPath();
    ctx.arc(centerX, centerY, radius, Math.PI, angle, false);
    ctx.lineWidth = 15;
    ctx.strokeStyle = "#00ffcc";
    ctx.stroke();

    // Aguja
    ctx.beginPath();
    ctx.moveTo(centerX, centerY);
    ctx.lineTo(centerX + (radius-20) * Math.cos(angle), centerY + (radius-20) * Math.sin(angle));
    ctx.lineWidth = 4;
    ctx.strokeStyle = "#ff5555";
    ctx.stroke();

    // Marcas
    for (let v = 0; v <= maxSpeed; v += 5) {
        let ang = Math.PI + (v / maxSpeed) * Math.PI;
        let inner = radius - (v % 10 === 0 ? 20 : 10);
        let outer = radius;
        ctx.beginPath();
        ctx.moveTo(centerX + inner * Math.cos(ang), centerY + inner * Math.sin(ang));
        ctx.lineTo(centerX + outer * Math.cos(ang), centerY + outer * Math.sin(ang));
        ctx.lineWidth = (v % 10 === 0 ? 3 : 1.5);
        ctx.strokeStyle = "#aaa";
        ctx.stroke();

        // Etiqueta cada 10
        if (v % 10 === 0) {
            ctx.fillStyle = "#fff";
            ctx.font = "14px Arial";
            ctx.textAlign = "center";
            ctx.textBaseline = "middle";
            ctx.fillText(v, centerX + (radius-35) * Math.cos(ang), centerY + (radius-35) * Math.sin(ang));
        }
    }

    // Texto de velocidad
    ctx.fillStyle = "#fff";
    ctx.font = "20px Arial";
    ctx.textAlign = "center";
    ctx.fillText(speed.toFixed(1) + " Mbps", centerX, centerY - 30);

    ctx.font = "16px Arial";
    ctx.fillText(label, centerX, centerY - 5);
}

// =================== Medición ===================
async function measurePing() {
    let t0 = performance.now();
    await fetch("?ping=" + Math.random(), {cache: "no-store"});
    return performance.now() - t0;
}

async function measureDownload() {
    let t0 = performance.now();
    let resp = await fetch("?action=download&rand=" + Math.random(), {cache: "no-store"});
    let blob = await resp.blob();
    let t1 = performance.now();
    let time = (t1 - t0) / 1000;
    return ((blob.size * 8) / (time * 1024 * 1024));
}

async function measureUpload() {
    let size = 2 * 1024 * 1024;
    let data = new Uint8Array(size);
    data.fill(1); // datos ficticios

    let t0 = performance.now();
    await fetch("?action=upload", {method: "POST", body: data});
    let t1 = performance.now();

    let time = (t1 - t0) / 1000;
    return ((size * 8) / (time * 1024 * 1024));
}

async function runTest() {
    document.getElementById("ping").innerText = "Ping: midiendo...";
    document.getElementById("download").innerText = "Descarga: midiendo...";
    document.getElementById("upload").innerText = "Subida: midiendo...";
    drawGauge(0, "Iniciando...");

    // Ping
    let ping = await measurePing();
    document.getElementById("ping").innerText = "Ping: " + ping.toFixed(2) + " ms";

    // Download
    let down = await measureDownload();
    document.getElementById("download").innerText = "Descarga: " + down.toFixed(2) + " Mbps";
    drawGauge(down, "Descarga");

    // Upload
    let up = await measureUpload();
    document.getElementById("upload").innerText = "Subida: " + up.toFixed(2) + " Mbps";
    drawGauge(up, "Subida");
}
</script>
</body>
</html>
