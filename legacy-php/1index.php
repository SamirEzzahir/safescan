<?php
require 'config.php';
$result = null;
$customUrlWarning = null;

if (isset($_GET['scan'])) {
    $key = trim($_GET['scan']);
    $stmt = $pdo->prepare("SELECT * FROM qr_registry WHERE qr_code_key = ? OR url_cible = ?");
    $stmt->execute([$key, $key]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$result) {
        $isHttp = str_starts_with(strtolower($key), 'http://');
        $result = [
            'qr_code_key' => $key,
            'titre' => 'QR Code Externe Non Référencé',
            'categorie' => 'Analyse Dynamique',
            'url_cible' => $key,
            'index_couleur' => $isHttp ? 'red' : 'orange',
            'remarque_citoyen' => $isHttp
                ? 'DANGER : Lien non chiffré (HTTP) et inconnu. Risque élevé de vol de données (Quishing).'
                : 'VIGILANCE : Domaine externe non certifié dans notre registre. Consultez sans saisir de données personnelles.',
            'conformite_cndp' => 'Principe de précaution (Loi 09-08 CNDP) : Ne transmettez aucune donnée sensible.'
        ];
    }

    $log = $pdo->prepare("INSERT INTO scan_logs (qr_key, index_detecte, action_prise) VALUES (?, ?, ?)");
    $log->execute([
        substr($result['qr_code_key'], 0, 80),
        strtoupper($result['index_couleur']),
        "Analyse QR ({$result['categorie']}) -> Index " . strtoupper($result['index_couleur'])
    ]);
}

$logs = $pdo->query("SELECT * FROM scan_logs ORDER BY id DESC LIMIT 4")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#0f172a">
    <link rel="manifest" href="manifest.json">
    <title>SafeScan Maroc — Anti-Quishing</title>
    <script src="https://unpkg.com" type="text/javascript"></script>
    <style>
        :root { --bg: #0f172a; --card: #1e293b; --text: #f8fafc; --muted: #94a3b8; }
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', system-ui, sans-serif; background: var(--bg); color: var(--text); margin: 0; padding: 0 0 40px; }
        .app-bar { background: #1e293b; padding: 16px 20px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #334155; position: sticky; top: 0; z-index: 10; }
        .logo { font-weight: 800; font-size: 18px; display: flex; align-items: center; gap: 8px; }
        .ribbon { display: inline-flex; gap: 3px; }
        .ribbon span { width: 6px; height: 18px; border-radius: 3px; }
        .container { max-width: 480px; margin: 18px auto; padding: 0 16px; }
        .card { background: var(--card); border-radius: 20px; padding: 20px; border: 1px solid #334155; margin-bottom: 16px; box-shadow: 0 10px 25px rgba(0,0,0,0.3); }
        h2 { margin: 0 0 8px; font-size: 18px; }
        p.sub { color: var(--muted); font-size: 13px; margin: 0 0 16px; line-height: 1.4; }
        .btn-cam { width: 100%; padding: 14px; background: #3b82f6; color: #fff; border: none; border-radius: 14px; font-size: 15px; font-weight: 700; cursor: pointer; margin-bottom: 12px; }
        #reader { width: 100%; border-radius: 14px; overflow: hidden; margin-bottom: 12px; display: none; }
        .sim-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .sim-btn { padding: 12px 10px; border-radius: 12px; border: 1px solid #334155; background: #0f172a; color: #fff; text-decoration: none; font-size: 12px; font-weight: 600; display: block; text-align: center; }
        .sim-btn:hover { border-color: #10b981; }

        /* Index Couleurs (Inspiration Edinburgh) */
        .res-box { border-radius: 20px; padding: 22px; text-align: center; margin-bottom: 16px; animation: fadeIn 0.3s ease; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
        .idx-green { background: rgba(16, 185, 129, 0.15); border: 2px solid #10b981; }
        .idx-orange { background: rgba(245, 158, 11, 0.15); border: 2px solid #f59e0b; }
        .idx-red { background: rgba(239, 68, 68, 0.18); border: 2px solid #ef4444; }
        .circle { width: 72px; height: 72px; border-radius: 50%; margin: 0 auto 12px; display: flex; align-items: center; justify-content: center; font-size: 34px; }
        .c-green { background: #10b981; color: #fff; }
        .c-orange { background: #f59e0b; color: #fff; }
        .c-red { background: #ef4444; color: #fff; }
        .remark { background: #0f172a; padding: 14px; border-radius: 12px; text-align: left; font-size: 13px; line-height: 1.5; margin: 14px 0; border: 1px solid #334155; }
        .action-btn { display: block; width: 100%; padding: 13px; border-radius: 12px; font-weight: 800; text-decoration: none; font-size: 14px; }
        .log-row { font-size: 11px; padding: 8px 0; border-bottom: 1px solid #334155; color: #cbd5e1; }
    </style>
</head>
<body>

<div class="app-bar">
    <div class="logo">
        <div class="ribbon">
            <span style="background:#10b981;"></span>
            <span style="background:#f59e0b;"></span>
            <span style="background:#ef4444;"></span>
        </div>
        SafeScan <span style="color:#10b981;">Maroc</span>
    </div>
    <a href="qr_cards.php" style="color:#60a5fa;font-size:12px;text-decoration:none;font-weight:700;">🖨️ QR Tests</a>
</div>

<div class="container">

    <?php if ($result):
        $col = $result['index_couleur'];
        $titles = ['green' => 'INDEX VERT : QR Code Sûr', 'orange' => 'INDEX ORANGE : Vigilance Requise', 'red' => 'INDEX ROUGE : DANGER QUISHING'];
        $icons = ['green' => '✓', 'orange' => '!', 'red' => '✕'];
    ?>
    <div class="res-box idx-<?= $col ?>">
        <div class="circle c-<?= $col ?>"><?= $icons[$col] ?></div>
        <h2 style="margin:0 0 6px;"><?= $titles[$col] ?></h2>
        <div style="font-size:13px;color:#cbd5e1;font-weight:600;"><?= htmlspecialchars($result['titre']) ?></div>
        <div style="font-size:11px;color:var(--muted);margin-top:4px;word-break:break-all;"><?= htmlspecialchars($result['url_cible']) ?></div>

        <div class="remark">
            <strong>💬 Remarque avant ouverture :</strong><br>
            <?= htmlspecialchars($result['remarque_citoyen']) ?><br><br>
            <strong>⚖️ Déontologie (Loi 09-08 CNDP) :</strong><br>
            <span style="color:#94a3b8;"><?= htmlspecialchars($result['conformite_cndp']) ?></span>
        </div>

        <?php if ($col === 'green'): ?>
            <a href="#ok" onclick="alert('✅ Ouverture sécurisée de : <?= htmlspecialchars($result['titre']) ?>')" class="action-btn" style="background:#10b981;color:#022c22;">Ouvrir le lien en sécurité →</a>
        <?php elseif ($col === 'orange'): ?>
            <a href="#warn" onclick="alert('⚠️ Mode Lecture Seule activé (Saisie RIB/Mot de passe bloquée)')" class="action-btn" style="background:#f59e0b;color:#451a03;">Continuer en mode Lecture Seule</a>
        <?php else: ?>
            <a href="index.php" class="action-btn" style="background:#ef4444;color:#fff;">🛡️ Lien Bloqué — Retourner en sécurité</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="card">
        <h2>📷 Scanner un QR Code</h2>
        <p class="sub">Vérifiez instantanément la fiabilité d'un QR Code (Menu Resto, Présence Cours, Virement RIB) avant d'ouvrir le lien.</p>

        <button class="btn-cam" onclick="startScanner()">Activer la Caméra Android</button>
        <div id="reader"></div>

        <div style="font-size:12px;color:var(--muted);margin:14px 0 8px;font-weight:700;">⚡ Tests Rapides (Scénarios Réels Maroc) :</div>
        <div class="sim-grid">
            <a href="?scan=RESTO-MENU-2026" class="sim-btn">🍽️ Menu Resto<br><span style="color:#10b981;">● Index Vert</span></a>
            <a href="?scan=PROF-PRESENCE-UM5" class="sim-btn">🎓 Présence Prof<br><span style="color:#10b981;">● Index Vert</span></a>
            <a href="?scan=RIB-VIREMENT-TIERS" class="sim-btn">🏦 QR RIB Virement<br><span style="color:#f59e0b;">● Index Orange</span></a>
            <a href="?scan=QUISHING-FAKE-BANK" class="sim-btn">☠️ Faux QR Piégé<br><span style="color:#ef4444;">● Index Rouge</span></a>
        </div>
    </div>

    <div class="card">
        <h2 style="font-size:15px;">🔐 Journal de Protection (Loi 05-20)</h2>
        <?php foreach ($logs as $l): ?>
        <div class="log-row">
            <strong>[<?= htmlspecialchars($l['index_detecte']) ?>]</strong> <?= htmlspecialchars($l['action_prise']) ?>
            <span style="float:right;color:#64748b;"><?= date('H:i', strtotime($l['created_at'])) ?></span>
        </div>
        <?php endforeach; ?>
    </div>

</div>

<script>
function startScanner() {
    const readerDiv = document.getElementById('reader');
    readerDiv.style.display = 'block';
    const html5QrCode = new Html5Qrcode("reader");
    html5QrCode.start(
        { facingMode: "environment" },
        { fps: 10, qrbox: { width: 220, height: 220 } },
        (decodedText) => {
            html5QrCode.stop();
            window.location.href = "?scan=" + encodeURIComponent(decodedText);
        },
        (errorMessage) => {}
    ).catch(err => {
        alert("Info Caméra : Sur Android en HTTP local, utilisez les boutons de test rapide ci-dessous ou activez HTTPS.");
        readerDiv.style.display = 'none';
    });
}
</script>
</body>
</html>