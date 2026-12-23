import express from 'express';
import pg from 'pg';
import { fileURLToPath } from 'node:url';
import path from 'node:path';

const app = express();
const pool = new pg.Pool({ connectionString: process.env.DATABASE_URL });
const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
app.use(express.json());

app.get('/api/stats', async (_req, res) => {
  try {
    const [counts, logs] = await Promise.all([
      pool.query("SELECT COUNT(*)::int AS total, COUNT(*) FILTER (WHERE index_detecte = 'RED')::int AS blocked FROM scan_logs"),
      pool.query('SELECT id, qr_key, index_detecte, action_prise, created_at FROM scan_logs ORDER BY id DESC LIMIT 10'),
    ]);
    res.json({ ...counts.rows[0], logs: logs.rows });
  } catch (error) { console.error(error); res.status(500).json({ error: 'Database unavailable' }); }
});

app.post('/api/scan', async (req, res) => {
  const key = typeof req.body?.key === 'string' ? req.body.key.trim() : '';
  if (!key || key.length > 2048) return res.status(400).json({ error: 'QR content must be 1–2048 characters' });
  try {
    const found = await pool.query('SELECT qr_code_key, titre, categorie, url_cible, index_couleur, remarque_citoyen, conformite_cndp FROM qr_registry WHERE qr_code_key = $1 OR url_cible = $1 LIMIT 1', [key]);
    const result = found.rows[0] ?? {
      qr_code_key: key,
      titre: 'QR Code externe non référencé',
      categorie: 'Analyse dynamique',
      url_cible: key,
      index_couleur: /^http:\/\//i.test(key) ? 'red' : 'orange',
      remarque_citoyen: /^http:\/\//i.test(key)
        ? 'Lien HTTP non chiffré et inconnu. Ne saisissez aucune donnée personnelle.'
        : 'Destination inconnue. Vérifiez son origine avant de continuer.',
      conformite_cndp: 'Principe de précaution : ne transmettez aucune donnée sensible.',
    };
    const color = result.index_couleur.toUpperCase();
    await pool.query('INSERT INTO scan_logs (qr_key, index_detecte, action_prise) VALUES ($1, $2, $3)', [result.qr_code_key.slice(0, 80), color, `Analyse QR (${result.categorie}) → Index ${color}`]);
    res.json(result);
  } catch (error) { console.error(error); res.status(500).json({ error: 'Database unavailable' }); }
});

app.use(express.static(path.join(root, 'dist')));
app.get('/{*path}', (_req, res) => res.sendFile(path.join(root, 'dist', 'index.html')));
app.listen(Number(process.env.PORT || 3001), () => console.log(`SafeScan API listening on ${process.env.PORT || 3001}`));
