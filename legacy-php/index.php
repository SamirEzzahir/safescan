<?php
require 'config.php';
$result = null;
$tab = $_GET['tab'] ?? 'home';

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
                : 'VIGILANCE : Domaine externe non certifié. Consultez sans saisir de données personnelles.',
            'conformite_cndp' => 'Principe de précaution (Loi 09-08 CNDP) : Ne transmettez aucune donnée sensible.'
        ];
    }

    $log = $pdo->prepare("INSERT INTO scan_logs (qr_key, index_detecte, action_prise) VALUES (?, ?, ?)");
    $log->execute([
        substr($result['qr_code_key'], 0, 80),
        strtoupper($result['index_couleur']),
        "Scan Réel ({$result['categorie']}) → Index " . strtoupper($result['index_couleur'])
    ]);
}

$totalScans = $pdo->query("SELECT COUNT(*) FROM scan_logs")->fetchColumn();
$blockedCount = $pdo->query("SELECT COUNT(*) FROM scan_logs WHERE index_detecte = 'RED'")->fetchColumn();
$logs = $pdo->query("SELECT * FROM scan_logs ORDER BY id DESC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#ffffff">
    <link rel="manifest" href="manifest.json">
    <link rel="icon" type="image/png" href="icon.png">
    <link rel="apple-touch-icon" href="icon.png">
    <title>SafeScan Maroc</title>
    <script src="https://unpkg.com" defer></script>
    <style>
        * { box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        body { font-family: system-ui, -apple-system, sans-serif; background: #f4f7fb; background-image: radial-gradient(#cbd5e1 1px, transparent 1px); background-size: 20px 20px; color: #0f172a; margin: 0; padding: 0 0 90px; min-height: 100vh; }
        .app-header { background: #ffffff; padding: 14px 18px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 4px 18px rgba(15, 23, 42, 0.06); position: sticky; top: 0; z-index: 20; }
        .brand { display: flex; align-items: center; gap: 10px; }
        .brand img { width: 42px; height: 42px; border-radius: 12px; box-shadow: 0 4px 12px rgba(37, 99, 235, 0.22); object-fit: cover; }
        .brand-title { font-weight: 900; font-size: 18px; color: #0f172a; line-height: 1.1; }
        .brand-sub { font-size: 11px; color: #10b981; font-weight: 700; }
        .qr-pill { background: #eff6ff; color: #2563eb; padding: 8px 12px; border-radius: 12px; font-size: 12px; font-weight: 800; text-decoration: none; border: 1px solid #bfdbfe; }
        .container { max-width: 480px; margin: 14px auto; padding: 0 14px; }
        .hero-card { background: #ffffff; border-radius: 24px; padding: 18px; margin-bottom: 14px; box-shadow: 0 10px 28px rgba(37, 99, 235, 0.09); border: 1px solid #e2e8f0; text-align: center; }
        .hero-img { width: 100%; max-height: 195px; object-fit: cover; border-radius: 16px; margin-bottom: 14px; border: 1px solid #f1f5f9; }
        .hero-card h1 { margin: 0 0 6px; font-size: 19px; font-weight: 900; color: #0f172a; }
        .hero-card p { margin: 0 0 14px; font-size: 13px; color: #64748b; line-height: 1.4; }
        .cam-btn { display: block; width: 100%; padding: 15px; background: linear-gradient(135deg, #2563eb 0%, #7c3aed 100%); color: #ffffff; border-radius: 16px; font-size: 15px; font-weight: 800; text-align: center; cursor: pointer; box-shadow: 0 8px 20px rgba(37, 99, 235, 0.3); }
        .kpi-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 14px; }
        .kpi-box { background: #ffffff; padding: 12px 8px; border-radius: 16px; text-align: center; box-shadow: 0 4px 12px rgba(0,0,0,0.04); border: 1px solid #e2e8f0; }
        .kpi-num { font-size: 20px; font-weight: 900; color: #0f172a; }
        .kpi-lbl { font-size: 10.5px; color: #64748b; font-weight: 700; margin-top: 2px; }
        .card { background: #ffffff; border-radius: 22px; padding: 18px; margin-bottom: 14px; box-shadow: 0 8px 24px rgba(15, 23, 42, 0.05); border: 1px solid #e2e8f0; }
        .card-title { font-size: 15px; font-weight: 800; color: #0f172a; margin: 0 0 12px; display: flex; justify-content: space-between; align-items: center; }
        .guide-item { display: flex; align-items: center; gap: 12px; padding: 11px 12px; border-radius: 14px; margin-bottom: 9px; font-size: 12.5px; line-height: 1.4; }
        .g-green { background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; }
        .g-orange { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; }
        .g-red { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
        .dot { width: 28px; height: 28px; border-radius: 50%; flex-shrink: 0; display: flex; align-items: center; justify-content: center; color: #fff; font-weight: 900; font-size: 14px; }
        .tip-box { background: linear-gradient(135deg, #eff6ff, #f5f3ff); border: 1px solid #ddd6fe; border-radius: 18px; padding: 15px; font-size: 12.5px; color: #1e1b4b; line-height: 1.5; margin-bottom: 14px; }
        .res-box { border-radius: 24px; padding: 22px; text-align: center; margin-bottom: 14px; background: #ffffff; box-shadow: 0 14px 32px rgba(0,0,0,0.1); }
        .idx-green { border: 3px solid #10b981; background: linear-gradient(180deg, #ecfdf5 0%, #ffffff 45%); }
        .idx-orange { border: 3px solid #f59e0b; background: linear-gradient(180deg, #fffbeb 0%, #ffffff 45%); }
        .idx-red { border: 3px solid #ef4444; background: linear-gradient(180deg, #fef2f2 0%, #ffffff 45%); }
        .circle { width: 74px; height: 74px; border-radius: 50%; margin: 0 auto 12px; display: flex; align-items: center; justify-content: center; font-size: 34px; font-weight: 900; color: #fff; }
        .c-green { background: #10b981; }
        .c-orange { background: #f59e0b; }
        .c-red { background: #ef4444; }
        .remark { background: #f8fafc; padding: 14px; border-radius: 14px; text-align: left; font-size: 13px; line-height: 1.5; margin: 14px 0; border: 1px solid #e2e8f0; color: #334155; }
        .action-btn { display: block; width: 100%; padding: 14px; border-radius: 14px; font-weight: 800; text-decoration: none; font-size: 14px; color: #fff; }
        .log-item { font-size: 12px; padding: 10px 0; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; }
        .badge-idx { padding: 3px 8px; border-radius: 6px; font-size: 10px; font-weight: 800; color: #fff; margin-right: 6px; }
        .law-card { background: #f8fafc; border-left: 4px solid #2563eb; padding: 13px; border-radius: 12px; margin-bottom: 10px; font-size: 13px; line-height: 1.5; }
        .bottom-nav { position: fixed; bottom: 0; left: 0; right: 0; background: #ffffff; border-top: 1px solid #e2e8f0; display: grid; grid-template-columns: repeat(4, 1fr); padding: 8px 0 10px; box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.06); z-index: 30; }
        .nav-item { text-align: center; text-decoration: none; color: #64748b; font-size: 11px; font-weight: 700; display: flex; flex-direction: column; align-items: center; gap: 3px; cursor: pointer; }
        .nav-item.active { color: #2563eb; }
        .nav-icon { font-size: 20px; }
    </style>
</head>
<body>
<header class="app-header">
    <div class="brand">
        <img src="icon.png" alt="Logo SafeScan">
        <div>
            <div class="brand-title">SafeScan <span style="color:#2563eb;">Maroc</span></div>
            <div class="brand-sub">● Bouclier Anti-Quishing Actif</div>
        </div>
    </div>
    <a href="qr_cards.php" class="qr-pill">🖨️ Planche QR</a>
</header>
<div class="container">
<?php if ($result):
        $col = $result['index_couleur'];
        $titles = ['green' => 'INDEX VERT : QR Code Sûr', 'orange' => 'INDEX ORANGE : Vigilance Requise', 'red' => 'INDEX ROUGE : DANGER QUISHING'];
        $titleColors = ['green' => '#059669', 'orange' => '#d97706', 'red' => '#dc2626'];
        $icons = ['green' => '✓', 'orange' => '!', 'red' => '✕'];
    ?>
    <div class="res-box idx-<?= $col ?>">
        <div class="circle c-<?= $col ?>"><?= $icons[$col] ?></div>
        <h2 style="margin:0 0 6px;color:<?= $titleColors[$col] ?>;font-size:20px;"><?= $titles[$col] ?></h2>
        <div style="font-size:14px;color:#0f172a;font-weight:700;"><?= htmlspecialchars($result['titre']) ?></div>
        <div style="font-size:11.5px;color:#64748b;margin-top:4px;word-break:break-all;"><?= htmlspecialchars($result['url_cible']) ?></div>
        <div class="remark">
            <strong>💬 Remarque avant ouverture :</strong><br>
            <?= htmlspecialchars($result['remarque_citoyen']) ?><br><br>
            <strong>⚖️ Déontologie (Loi 09-08 CNDP) :</strong><br>
            <span style="color:#475569;"><?= htmlspecialchars($result['conformite_cndp']) ?></span>
        </div>
        <?php if ($col === 'green'): ?>
            <a href="index.php" onclick="alert('✅ Ouverture sécurisée autorisée !')" class="action-btn" style="background:#10b981;">Ouvrir le lien en sécurité →</a>
        <?php elseif ($col === 'orange'): ?>
            <a href="index.php" onclick="alert('⚠️ Mode Lecture Seule activé')" class="action-btn" style="background:#f59e0b;">Continuer en mode Lecture Seule</a>
        <?php else: ?>
            <a href="index.php" class="action-btn" style="background:#ef4444;">🛡️ Lien Bloqué — Retourner en sécurité</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if ($tab === 'home'): ?>
        <div class="hero-card">
            <img src="hero_quishing.png" alt="Protection QR" class="hero-img">
            <h1>Scannez en toute confiance</h1>
            <p>Comme le ruban d'Edinburgh, un signal couleur immédiat vous protège avant d'ouvrir un QR Code (Resto, RIB, Présence).</p>
            <label for="qr-file" class="cam-btn">📸 Scanner / Photographier un QR Code</label>
            <input type="file" id="qr-file" accept="image/*" capture="environment" style="display:none;" onchange="scanFromFile(this)">
        </div>
        <div class="kpi-row">
            <div class="kpi-box"><div class="kpi-num" style="color:#2563eb;"><?= $totalScans ?></div><div class="kpi-lbl">Scans Vérifiés</div></div>
            <div class="kpi-box"><div class="kpi-num" style="color:#ef4444;"><?= $blockedCount ?></div><div class="kpi-lbl">Pièges Bloqués</div></div>
            <div class="kpi-box"><div class="kpi-num" style="color:#10b981;">100%</div><div class="kpi-lbl">Loi 09-08 CNDP</div></div>
        </div>
        <div class="card">
            <div class="card-title"><span>🎗️ Comprendre l'Index Couleur</span></div>
            <div class="guide-item g-green"><div class="dot" style="background:#10b981;">✓</div><div><strong>Index Vert (Sûr) :</strong> Domaine officiel certifié (Menu Resto, Présence Université). Navigation libre.</div></div>
            <div class="guide-item g-orange"><div class="dot" style="background:#f59e0b;">!</div><div><strong>Index Orange (Vigilance) :</strong> Partage RIB ou site externe. Vérifiez le destinataire, aucun code PIN.</div></div>
            <div class="guide-item g-red"><div class="dot" style="background:#ef4444;">✕</div><div><strong>Index Rouge (Quishing Bloqué) :</strong> Faux site détecté. Blocage automatique (Loi 05-20).</div></div>
        </div>
        <div class="tip-box">
            <strong>💡 Le Réflexe Anti-Quishing (SNRT & CyberSec) :</strong><br>
            Un fraudeur peut coller un faux autocollant QR sur le menu d'un café ou sur un avis de virement. Vérifiez toujours l'index couleur avant de valider !
        </div>
    <?php elseif ($tab === 'history'): ?>
        <div class="card">
            <div class="card-title"><span>📜 Historique & Audit (Loi 05-20)</span></div>
            <?php if (!$logs): ?><p style="color:#64748b;font-size:13px;">Aucun scan enregistré pour le moment.</p><?php endif; ?>
            <?php foreach ($logs as $l):
                $bg = ['GREEN'=>'#10b981','ORANGE'=>'#f59e0b','RED'=>'#ef4444'][$l['index_detecte']] ?? '#64748b';
            ?>
            <div class="log-item">
                <div><span class="badge-idx" style="background:<?= $bg ?>;"><?= $l['index_detecte'] ?></span><?= htmlspecialchars($l['action_prise']) ?></div>
                <span style="color:#94a3b8;font-size:11px;"><?= date('H:i', strtotime($l['created_at'])) ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    <?php elseif ($tab === 'laws'): ?>
        <div class="card">
            <div class="card-title"><span>⚖️ Déontologie & Cadre Légal</span></div>
            <div class="law-card"><strong>🇲🇦 Loi 09-08 (CNDP) :</strong><br>SafeScan analyse la destination du QR Code sans collecter l'identité, la CIN ou le GPS de l'usager.</div>
            <div class="law-card" style="border-left-color:#10b981;"><strong>🛡️ Loi 05-20 (Cybersécurité) :</strong><br>Prévention proactive contre le Quishing et journalisation sécurisée des menaces bloquées.</div>
            <div class="law-card" style="border-left-color:#f59e0b;"><strong>🎗️ Inspiration Edinburgh :</strong><br>Comme le ruban coloré de l'autisme à Edinburgh, le code couleur informe immédiatement sans jargon technique.</div>
        </div>
    <?php endif; ?>
</div>

<nav class="bottom-nav">
    <a href="?tab=home" class="nav-item <?= $tab==='home'?'active':'' ?>"><span class="nav-icon">🏠</span><span>Accueil</span></a>
    <label for="qr-file" class="nav-item"><span class="nav-icon">📷</span><span>Scanner</span></label>
    <a href="?tab=history" class="nav-item <?= $tab==='history'?'active':'' ?>"><span class="nav-icon">📜</span><span>Historique</span></a>
    <a href="?tab=laws" class="nav-item <?= $tab==='laws'?'active':'' ?>"><span class="nav-icon">⚖️</span><span>Lois CNDP</span></a>
</nav>

<div id="qr-reader-hidden" style="display:none;"></div>
<script>
function scanFromFile(input) {
    if (!input.files || input.files.length === 0) return;
    const file = input.files[0];
    if (typeof Html5Qrcode === "undefined") {
        alert("Vérifiez la connexion internet du téléphone pour charger le décodeur QR.");
        return;
    }
    const html5QrCode = new Html5Qrcode("qr-reader-hidden");
    html5QrCode.scanFile(file, true)
        .then(decodedText => { window.location.href = "?scan=" + encodeURIComponent(decodedText); })
        .catch(err => { alert("❌ QR Code non lisible sur la photo. Rapprochez-vous du QR Code et réessayez."); });
}
</script>
</body>
</html>