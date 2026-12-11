-- Niveau 3 partie 2 : les préférences ont leur propre table (avant : deux colonnes de « user »).
CREATE TABLE preference_utilisateur (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL UNIQUE REFERENCES user(id) ON DELETE CASCADE,
    langue TEXT NOT NULL DEFAULT 'fr' CHECK (langue IN ('fr', 'mg', 'en')),
    notifications INTEGER NOT NULL DEFAULT 1 CHECK (notifications IN (0, 1)),
    modifie_le TEXT NOT NULL DEFAULT (datetime('now'))
);

-- Les choix déjà faits sont gardés
INSERT INTO preference_utilisateur (user_id, langue, notifications)
SELECT id, langue, notifications FROM user;

ALTER TABLE user DROP COLUMN langue;
ALTER TABLE user DROP COLUMN notifications;

-- Formulaires déjà enregistrés : un nouvel essai après une coupure ne crée pas de doublon.
CREATE TABLE envoi_formulaire (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL REFERENCES user(id) ON DELETE CASCADE,
    cle TEXT NOT NULL,
    retour TEXT NOT NULL,
    cree_le TEXT NOT NULL DEFAULT (datetime('now')),
    UNIQUE (user_id, cle)
);

CREATE INDEX idx_envoi_formulaire_date ON envoi_formulaire (cree_le);
