import React, { useEffect, useRef, useState } from 'react';
import { createRoot } from 'react-dom/client';
import { Html5Qrcode } from 'html5-qrcode';
import QRCode from 'qrcode';
import './style.css';

const examples = [
  ['RESTO-MENU-2026', 'Menu Digital — Café & Resto Riyad', 'green'],
  ['PROF-PRESENCE-UM5', 'Feuille de Présence — Cours CyberSec', 'green'],
  ['RIB-VIREMENT-TIERS', 'Partage RIB / IBAN — Virement', 'orange'],
  ['QUISHING-FAKE-BANK', 'Faux QR piégé (démonstration)', 'red'],
];
const labels = { green: 'INDEX VERT : QR connu', orange: 'INDEX ORANGE : Vigilance requise', red: 'INDEX ROUGE : Danger potentiel' };

function App() {
  const [tab, setTab] = useState('home');
  const [result, setResult] = useState(null);
  const [stats, setStats] = useState({ total: 0, blocked: 0, logs: [] });
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);
  const fileRef = useRef(null);
  const readerId = 'qr-reader-hidden';
  async function loadStats() {
    try { const r = await fetch('/api/stats'); if (!r.ok) throw Error(); setStats(await r.json()); }
    catch { setError('Impossible de charger les données. Vérifiez la connexion à PostgreSQL.'); }
  }
  useEffect(() => { loadStats(); }, []);
  async function scan(key) {
    setBusy(true); setError('');
    try {
      const r = await fetch('/api/scan', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ key }) });
      const data = await r.json();
      if (!r.ok) throw Error(data.error || 'Scan impossible');
      setResult(data); setTab('home'); await loadStats();
    } catch (e) { setError(e.message); }
    finally { setBusy(false); }
  }
  async function scanFile(event) {
    const file = event.target.files?.[0];
    if (!file) return;
    setBusy(true); setError('');
    try {
      const reader = new Html5Qrcode(readerId);
      const decoded = await reader.scanFile(file, true);
      await scan(decoded);
    } catch { setError('QR Code illisible. Prenez une photo plus nette et réessayez.'); }
    finally { event.target.value = ''; setBusy(false); }
  }
  const pickFile = () => fileRef.current?.click();
  const openScanner = () => { setError(''); setTab('scanner'); };
  return <>
    <header className="app-header"><div className="brand"><img src="/icon.png" alt="SafeScan"/><div><div className="brand-title">SafeScan <span>Maroc</span></div><div className="brand-sub">● Bouclier anti-quishing</div></div></div><button className="qr-pill" onClick={() => setTab('cards')}>Planche QR</button></header>
    <main className={tab === 'cards' ? 'container wide' : 'container'}>
      {error && <div className="error" role="alert">{error}</div>}
      {tab === 'home' && <>
        {result && <section className={`res-box idx-${result.index_couleur}`}><div className={`circle c-${result.index_couleur}`}>{result.index_couleur === 'green' ? '✓' : result.index_couleur === 'red' ? '×' : '!'}</div><h2>{labels[result.index_couleur]}</h2><strong>{result.titre}</strong><div className="url">{result.url_cible}</div><div className="remark"><strong>Remarque avant ouverture</strong><p>{result.remarque_citoyen}</p><strong>Protection des données</strong><p>{result.conformite_cndp}</p></div><button className="action-btn" onClick={() => setResult(null)}>Retourner à l’accueil</button></section>}
        <section className="hero-card"><img src="/hero_quishing.png" alt="Protection contre les QR frauduleux" className="hero-img"/><h1>Scannez en toute confiance</h1><p>Vérifiez la destination d’un QR Code avant de l’ouvrir.</p><button className="cam-btn" onClick={openScanner} disabled={busy}>📷 Scanner un QR Code</button><button className="secondary-btn" onClick={pickFile} disabled={busy}>Choisir une photo</button></section>
        <div className="kpi-row"><div className="kpi-box"><b>{stats.total}</b><small>Scans vérifiés</small></div><div className="kpi-box"><b>{stats.blocked}</b><small>Alertes rouges</small></div><div className="kpi-box"><b>3</b><small>Niveaux de risque</small></div></div>
        <section className="card"><h2>Comprendre l’index couleur</h2><div className="guide green"><b>✓ Vert</b><span>QR présent dans le registre de démonstration.</span></div><div className="guide orange"><b>! Orange</b><span>Destination inconnue ou données financières. Vérifiez avant d’agir.</span></div><div className="guide red"><b>× Rouge</b><span>QR signalé ou lien HTTP non chiffré. Ne saisissez aucune donnée.</span></div></section>
        <div className="tip-box">Un fraudeur peut coller un faux QR sur un menu ou un avis. Vérifiez l’adresse et confirmez le destinataire par un canal indépendant.</div>
      </>}
      {tab === 'scanner' && <Scanner onScan={scan} onFile={pickFile} onClose={() => setTab('home')}/>}
      {tab === 'history' && <section className="card"><h2>Historique des scans</h2>{stats.logs.length ? stats.logs.map(log => <div className="log-item" key={log.id}><span><b className={`badge ${log.index_detecte.toLowerCase()}`}>{log.index_detecte}</b>{log.action_prise}</span><time>{new Date(log.created_at).toLocaleString('fr-MA')}</time></div>) : <p>Aucun scan enregistré.</p>}</section>}
      {tab === 'laws' && <section className="card"><h2>Protection des données</h2><div className="law-card"><b>Loi 09-08 (CNDP)</b><p>L’application n’a pas besoin de votre nom, CIN ou position GPS pour analyser un QR Code.</p></div><div className="law-card"><b>Loi 05-20 (cybersécurité)</b><p>Le journal enregistre le contenu du QR et le niveau attribué. Évitez de scanner des données personnelles sensibles.</p></div><p className="note">L’index est une aide à la décision. Un QR inconnu ou marqué vert ne garantit pas la sécurité du site visité.</p></section>}
      {tab === 'cards' && <><h1 className="page-title">Planche de test QR Codes</h1><div className="cards-grid">{examples.map(([key, title, color]) => <QRCard key={key} value={key} title={title} color={color} onTest={() => scan(key)}/>)}</div></>}
    </main>
    <nav className="bottom-nav"><button onClick={() => setTab('home')} className={tab === 'home' ? 'active' : ''}>⌂<small>Accueil</small></button><button onClick={openScanner} className={tab === 'scanner' ? 'active' : ''}>▣<small>Scanner</small></button><button onClick={() => { setTab('history'); loadStats(); }} className={tab === 'history' ? 'active' : ''}>◷<small>Historique</small></button><button onClick={() => setTab('laws')} className={tab === 'laws' ? 'active' : ''}>⚖<small>Données</small></button></nav>
    <input ref={fileRef} type="file" accept="image/*" onChange={scanFile} hidden/><div id={readerId} hidden/>
  </>;
}
function Scanner({ onScan, onFile, onClose }) {
  const [cameraError, setCameraError] = useState('');
  useEffect(() => {
    let cancelled = false;
    let detected = false;
    const reader = new Html5Qrcode('live-qr-reader');
    reader.start(
      { facingMode: 'environment' },
      { fps: 10, qrbox: (width, height) => { const size = Math.min(260, Math.floor(Math.min(width, height) * 0.8)); return { width: size, height: size }; } },
      async (decoded) => {
        if (detected || cancelled) return;
        detected = true;
        try { await reader.stop(); } catch { /* Camera may already be stopped. */ }
        if (!cancelled) onScan(decoded);
      },
      () => {},
    ).then(async () => {
      if (cancelled) await reader.stop();
    }).catch(() => {
      if (!cancelled) setCameraError('Caméra indisponible. Autorisez son accès, utilisez localhost ou HTTPS, ou choisissez une photo.');
    });
    return () => {
      cancelled = true;
      if (reader.isScanning) reader.stop().catch(() => {});
    };
  }, []);
  return <section className="card scanner-card"><h2>Scanner un QR Code</h2><p>Placez le QR Code dans le cadre. La lecture démarre automatiquement.</p><div id="live-qr-reader"/>{cameraError && <p className="error" role="alert">{cameraError}</p>}<button className="secondary-btn" onClick={onFile}>Choisir une photo</button><button className="secondary-btn" onClick={onClose}>Fermer la caméra</button></section>;
}
function QRCard({ value, title, color, onTest }) {
  const [url, setUrl] = useState('');
  useEffect(() => { QRCode.toDataURL(value, { width: 180, margin: 2 }).then(setUrl); }, [value]);
  return <div className="qr-card"><span className={`badge ${color}`}>INDEX {color === 'green' ? 'VERT' : color === 'orange' ? 'ORANGE' : 'ROUGE'}</span><h2>{title}</h2>{url && <img src={url} alt={`QR ${value}`}/>}<small>{value}</small><button onClick={onTest}>Tester ce QR</button></div>;
}
createRoot(document.getElementById('root')).render(<App/>);
