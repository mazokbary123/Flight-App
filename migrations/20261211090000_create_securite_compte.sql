-- Niveau 3, partie 1 : mot de passe oublié, vérification de l'e-mail, journal, historique des commandes.

-- Jetons des liens envoyés par e-mail. On garde seulement leur hash (SHA-256), jamais le jeton.
CREATE TABLE IF NOT EXISTS jeton_compte (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL REFERENCES user(id) ON DELETE CASCADE,
    type TEXT NOT NULL CHECK (type IN ('mot_de_passe', 'email')),
    jeton_hash TEXT NOT NULL UNIQUE,
    email TEXT NOT NULL,
    expire_le TEXT NOT NULL,
    utilise_le TEXT DEFAULT NULL,
    cree_le TEXT NOT NULL DEFAULT (datetime('now'))
);

-- Demandes de lien : sert à limiter leur nombre (par adresse e-mail et par adresse IP).
CREATE TABLE IF NOT EXISTS demande_lien (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT NOT NULL,
    adresse_ip TEXT NOT NULL,
    cree_le TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE INDEX IF NOT EXISTS idx_demande_lien_email ON demande_lien (email, cree_le);
CREATE INDEX IF NOT EXISTS idx_demande_lien_ip ON demande_lien (adresse_ip, cree_le);

-- Vérification de l'adresse (NULL = pas vérifiée) et nouvelle adresse en attente de confirmation.
ALTER TABLE user ADD COLUMN email_verifie_le TEXT DEFAULT NULL;
ALTER TABLE user ADD COLUMN email_en_attente TEXT DEFAULT NULL;

-- Les comptes créés avant cette fonction sont considérés comme vérifiés.
UPDATE user SET email_verifie_le = cree_le;

-- Le journal accepte maintenant toutes les actions sensibles (avant : suppressions seulement).
-- SQLite ne sait pas changer une contrainte : on recopie la table.
CREATE TABLE journal_action_nouveau (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    table_cible TEXT NOT NULL,
    ligne_id INTEGER NOT NULL DEFAULT 0,
    action TEXT NOT NULL,
    auteur_id INTEGER REFERENCES user(id),
    email TEXT NOT NULL DEFAULT '',
    adresse_ip TEXT NOT NULL DEFAULT '',
    detail TEXT NOT NULL DEFAULT '',
    cree_le TEXT NOT NULL DEFAULT (datetime('now'))
);

INSERT INTO journal_action_nouveau (id, table_cible, ligne_id, action, auteur_id, email, detail, cree_le)
SELECT id, table_cible, ligne_id, action,
       (SELECT user.id FROM user WHERE user.id = journal_action.auteur_id),
       COALESCE((SELECT user.email FROM user WHERE user.id = journal_action.auteur_id), ''),
       detail, cree_le
FROM journal_action;

DROP TABLE journal_action;

ALTER TABLE journal_action_nouveau RENAME TO journal_action;

CREATE INDEX IF NOT EXISTS idx_journal_action_cible ON journal_action (table_cible, ligne_id, cree_le);
CREATE INDEX IF NOT EXISTS idx_journal_action_date ON journal_action (cree_le);

-- Historique des commandes : ancien statut (NULL à la création), rempli aussi pour les lignes existantes.
ALTER TABLE commande_historique ADD COLUMN ancien_statut TEXT DEFAULT NULL;

UPDATE commande_historique SET ancien_statut = (
    SELECT avant.statut FROM commande_historique AS avant
    WHERE avant.commande_id = commande_historique.commande_id AND avant.id < commande_historique.id
    ORDER BY avant.id DESC LIMIT 1
);
