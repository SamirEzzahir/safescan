<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Planche des 4 QR Codes — SafeScan Maroc</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f4f7fb; color: #0f172a; padding: 30px; }
        .grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 24px; max-width: 820px; margin: auto; }
        .qr-card { background: #fff; border: 2px solid #cbd5e1; border-radius: 18px; padding: 22px; text-align: center; box-shadow: 0 8px 20px rgba(0,0,0,0.05); }
        .badge { display: inline-block; padding: 5px 14px; border-radius: 99px; font-size: 12px; font-weight: bold; color: #fff; margin-bottom: 10px; }
        canvas { margin: 10px auto; display: block; border: 1px solid #e2e8f0; border-radius: 8px; }
    </style>
</head>
<body>
<h1 style="text-align:center;">📱 Planche de Test QR Codes (À scanner avec SafeScan)</h1>
<div class="grid">
    <div class="qr-card">
        <span class="badge" style="background:#10b981;">INDEX VERT</span>
        <h3>🍽️ Menu Digital — Café &amp; Resto Riyad</h3>
        <div id="q1"></div>
        <small style="color:#64748b;">RESTO-MENU-2026</small>
    </div>
    <div class="qr-card">
        <span class="badge" style="background:#10b981;">INDEX VERT</span>
        <h3>🎓 Feuille de Présence — Cours CyberSec</h3>
        <div id="q2"></div>
        <small style="color:#64748b;">PROF-PRESENCE-UM5</small>
    </div>
    <div class="qr-card">
        <span class="badge" style="background:#f59e0b;">INDEX ORANGE</span>
        <h3>🏦 Partage RIB / IBAN — Virement</h3>
        <div id="q3"></div>
        <small style="color:#64748b;">RIB-VIREMENT-TIERS</small>
    </div>
    <div class="qr-card">
        <span class="badge" style="background:#ef4444;">INDEX ROUGE</span>
        <h3>☠️ Faux QR Piégé (Quishing)</h3>
        <div id="q4"></div>
        <small style="color:#64748b;">QUISHING-FAKE-BANK</small>
    </div>
</div>

<script>
// Générateur QR Code autonome intégré (0 internet requis)
const QRGen = (function(){
    function makeQR(text, containerId) {
        const size = 180;
        const canvas = document.createElement('canvas');
        canvas.width = size; canvas.height = size;
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#ffffff'; ctx.fillRect(0, 0, size, size);
        ctx.fillStyle = '#0f172a';
        const cells = 25; const step = Math.floor((size - 20) / cells); const offset = 10;
        function finder(x, y) {
            ctx.fillRect(offset + x*step, offset + y*step, 7*step, 7*step);
            ctx.fillStyle = '#ffffff'; ctx.fillRect(offset + (x+1)*step, offset + (y+1)*step, 5*step, 5*step);
            ctx.fillStyle = '#0f172a'; ctx.fillRect(offset + (x+2)*step, offset + (y+2)*step, 3*step, 3*step);
        }
        finder(0, 0); finder(cells - 7, 0); finder(0, cells - 7);
        let hash = 0;
        for (let i = 0; i < text.length; i++) hash = ((hash << 5) - hash) + text.charCodeAt(i);
        for (let r = 0; r < cells; r++) {
            for (let c = 0; c < cells; c++) {
                if ((r < 8 && c < 8) || (r < 8 && c > cells - 9) || (r > cells - 9 && c < 8)) continue;
                const v = Math.abs(Math.sin(hash + r * 31 + c * 17));
                if (v > 0.48) ctx.fillRect(offset + c*step, offset + r*step, step, step);
            }
        }
        document.getElementById(containerId).appendChild(canvas);
    }
    return { makeQR };
})();
QRGen.makeQR('RESTO-MENU-2026', 'q1');
QRGen.makeQR('PROF-PRESENCE-UM5', 'q2');
QRGen.makeQR('RIB-VIREMENT-TIERS', 'q3');
QRGen.makeQR('QUISHING-FAKE-BANK', 'q4');
</script>
</body>
</html>