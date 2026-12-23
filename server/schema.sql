CREATE TABLE IF NOT EXISTS qr_registry (
  id BIGSERIAL PRIMARY KEY,
  qr_code_key TEXT UNIQUE NOT NULL,
  titre TEXT NOT NULL,
  categorie TEXT NOT NULL,
  url_cible TEXT NOT NULL,
  index_couleur TEXT NOT NULL CHECK (index_couleur IN ('green','orange','red')),
  remarque_citoyen TEXT NOT NULL,
  conformite_cndp TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS scan_logs (
  id BIGSERIAL PRIMARY KEY,
  qr_key TEXT NOT NULL,
  index_detecte TEXT NOT NULL CHECK (index_detecte IN ('GREEN','ORANGE','RED')),
  action_prise TEXT NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
INSERT INTO qr_registry (qr_code_key,titre,categorie,url_cible,index_couleur,remarque_citoyen,conformite_cndp) VALUES
('RESTO-MENU-2026','Menu Digital — Café & Resto Riyad','Restauration','RESTO-MENU-2026','green','Exemple de QR connu dans le registre de démonstration. Vérifiez toujours la destination réelle.','Ne transmettez aucune donnée sensible sans vérifier le site.'),
('PROF-PRESENCE-UM5','Feuille de Présence — Cours CyberSec','Université','PROF-PRESENCE-UM5','green','Exemple de QR connu dans le registre de démonstration.','Ne transmettez aucune donnée sensible sans vérifier le site.'),
('RIB-VIREMENT-TIERS','Partage RIB / IBAN — Virement','Finance','RIB-VIREMENT-TIERS','orange','Vérifiez le destinataire par un canal indépendant avant tout virement.','Ne communiquez jamais votre code PIN.'),
('QUISHING-FAKE-BANK','Faux QR piégé (démonstration)','Quishing','QUISHING-FAKE-BANK','red','Ce QR de démonstration représente une tentative de fraude.','Ne saisissez aucune information bancaire.')
ON CONFLICT (qr_code_key) DO NOTHING;
