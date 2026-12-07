-- Besoin 7 : suppression logique, corbeille, journal des actions.

-- Suppression logique : un produit supprimé reste en base, caché du catalogue.
ALTER TABLE produit ADD COLUMN supprime_le TEXT DEFAULT NULL;
CREATE INDEX IF NOT EXISTS idx_produit_supprime ON produit (supprime_le);

-- Journal des actions : qui a supprimé / restauré / supprimé définitivement quoi.
CREATE TABLE IF NOT EXISTS journal_action (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    table_cible TEXT NOT NULL,
    ligne_id INTEGER NOT NULL,
    action TEXT NOT NULL CHECK (action IN ('suppression', 'restauration', 'suppression_definitive')),
    auteur_id INTEGER NOT NULL REFERENCES user(id),
    detail TEXT NOT NULL DEFAULT '',
    cree_le TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE INDEX IF NOT EXISTS idx_journal_action_cible ON journal_action (table_cible, ligne_id, cree_le);
