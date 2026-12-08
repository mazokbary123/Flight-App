-- schema.sql : structure de la base SQLite (tables, contraintes, index), sans données.
-- Recréer une base vide :
--   sqlite3 ecommerce.sqlite < schema.sql
--   sqlite3 ecommerce.sqlite < seed.sql
-- (ou `php runway migrate`, qui applique les fichiers de migrations/ dans l'ordre).
-- Schéma dessiné : docs/modele-donnees.md

CREATE TABLE IF NOT EXISTS posts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    title TEXT NOT NULL,
    content TEXT,
    created_at TEXT,
    updated_at TEXT
);

CREATE TABLE IF NOT EXISTS user (
    id                 INTEGER PRIMARY KEY AUTOINCREMENT,
    email              TEXT NOT NULL UNIQUE,
    mot_de_passe_hash  TEXT NOT NULL,
    cree_le            TEXT NOT NULL DEFAULT (datetime('now')),
    role               TEXT NOT NULL DEFAULT 'client' CHECK (role IN ('client', 'admin', 'gestionnaire')),
    nom                TEXT NOT NULL DEFAULT '',
    langue             TEXT NOT NULL DEFAULT 'fr' CHECK (langue IN ('fr', 'mg', 'en')),
    notifications      INTEGER NOT NULL DEFAULT 1 CHECK (notifications IN (0, 1))
);

CREATE TABLE IF NOT EXISTS tentative_connexion (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    email       TEXT NOT NULL,
    adresse_ip  TEXT NOT NULL,
    reussie     INTEGER NOT NULL,
    cree_le     TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE INDEX IF NOT EXISTS idx_tentative_email_date ON tentative_connexion (email, cree_le);

CREATE INDEX IF NOT EXISTS idx_tentative_ip_date ON tentative_connexion (adresse_ip, cree_le);

CREATE TABLE IF NOT EXISTS categorie (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS produit (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    categorie_id INTEGER NOT NULL REFERENCES categorie(id),
    nom TEXT NOT NULL,
    description TEXT NOT NULL DEFAULT '',
    prix INTEGER NOT NULL CHECK (prix > 0),
    stock INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0),
    cree_le TEXT NOT NULL DEFAULT (datetime('now')),
    modifie_le TEXT NOT NULL DEFAULT (datetime('now')),
    supprime_le TEXT DEFAULT NULL
);

CREATE INDEX IF NOT EXISTS idx_produit_categorie ON produit (categorie_id);

CREATE INDEX IF NOT EXISTS idx_produit_nom ON produit (nom);

CREATE INDEX IF NOT EXISTS idx_produit_prix ON produit (prix);

CREATE INDEX IF NOT EXISTS idx_produit_supprime ON produit (supprime_le);

-- Panier gardé en base : il survit au rafraîchissement et à la déconnexion.
CREATE TABLE IF NOT EXISTS panier_ligne (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL REFERENCES user(id) ON DELETE CASCADE,
    produit_id INTEGER NOT NULL REFERENCES produit(id),
    quantite INTEGER NOT NULL CHECK (quantite > 0),
    UNIQUE (user_id, produit_id)
);

CREATE TABLE IF NOT EXISTS commande (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL REFERENCES user(id),
    statut TEXT NOT NULL DEFAULT 'en_attente' CHECK (statut IN ('en_attente', 'expediee', 'livree', 'annulee')),
    adresse TEXT NOT NULL,
    total INTEGER NOT NULL CHECK (total >= 0),
    cree_le TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE INDEX IF NOT EXISTS idx_commande_user ON commande (user_id, cree_le);

CREATE INDEX IF NOT EXISTS idx_commande_statut ON commande (statut, cree_le);

-- Prix copié au moment de la commande : un changement de prix ne modifie pas les anciennes commandes.
CREATE TABLE IF NOT EXISTS commande_ligne (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    commande_id INTEGER NOT NULL REFERENCES commande(id) ON DELETE CASCADE,
    produit_id INTEGER NOT NULL REFERENCES produit(id),
    quantite INTEGER NOT NULL CHECK (quantite > 0),
    prix_unitaire INTEGER NOT NULL CHECK (prix_unitaire > 0)
);

CREATE INDEX IF NOT EXISTS idx_commande_ligne_commande ON commande_ligne (commande_id);

-- Besoin 5 : historique des changements de statut d'une commande.
CREATE TABLE IF NOT EXISTS commande_historique (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    commande_id INTEGER NOT NULL REFERENCES commande(id) ON DELETE CASCADE,
    statut TEXT NOT NULL,
    auteur_id INTEGER REFERENCES user(id),
    cree_le TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE INDEX IF NOT EXISTS idx_commande_historique_commande ON commande_historique (commande_id, cree_le);

-- Journal des suppressions, restaurations et suppressions définitives.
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
