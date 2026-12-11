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
    email_verifie_le   TEXT DEFAULT NULL,
    email_en_attente   TEXT DEFAULT NULL
);

-- Préférences : une ligne par compte (pas de ligne = français, notifications activées).
CREATE TABLE IF NOT EXISTS preference_utilisateur (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL UNIQUE REFERENCES user(id) ON DELETE CASCADE,
    langue TEXT NOT NULL DEFAULT 'fr' CHECK (langue IN ('fr', 'mg', 'en')),
    notifications INTEGER NOT NULL DEFAULT 1 CHECK (notifications IN (0, 1)),
    modifie_le TEXT NOT NULL DEFAULT (datetime('now'))
);

-- Formulaires déjà enregistrés : un nouvel essai après une coupure ne crée pas de doublon.
CREATE TABLE IF NOT EXISTS envoi_formulaire (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL REFERENCES user(id) ON DELETE CASCADE,
    cle TEXT NOT NULL,
    retour TEXT NOT NULL,
    cree_le TEXT NOT NULL DEFAULT (datetime('now')),
    UNIQUE (user_id, cle)
);

CREATE INDEX IF NOT EXISTS idx_envoi_formulaire_date ON envoi_formulaire (cree_le);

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
    cree_le TEXT NOT NULL DEFAULT (datetime('now')),
    ancien_statut TEXT DEFAULT NULL
);

CREATE INDEX IF NOT EXISTS idx_commande_historique_commande ON commande_historique (commande_id, cree_le);

-- Journal des actions sensibles (connexions échouées, suppressions, changements de rôle...).
CREATE TABLE IF NOT EXISTS journal_action (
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

CREATE INDEX IF NOT EXISTS idx_journal_action_cible ON journal_action (table_cible, ligne_id, cree_le);

CREATE INDEX IF NOT EXISTS idx_journal_action_date ON journal_action (cree_le);

-- Cette base contient déjà toutes les migrations : `php runway migrate` ne les rejoue pas.
CREATE TABLE IF NOT EXISTS _migrations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE,
    applied_at TEXT NOT NULL
);

INSERT INTO _migrations (name, applied_at) VALUES
    ('20240803000000_create_posts.sql', datetime('now')),
    ('20261205193000_create_auth_tables.sql', datetime('now')),
    ('20261206100000_create_boutique.sql', datetime('now')),
    ('20261207100000_create_suppression.sql', datetime('now')),
    ('20261207120000_create_profil.sql', datetime('now')),
    ('202612081000000_create_role_gestionnaire.sql', datetime('now')),
    ('202612082000000_create_role_gestionnaire.sql', datetime('now')),
    ('20261211090000_create_securite_compte.sql', datetime('now')),
    ('20261211140000_create_preference_utilisateur.sql', datetime('now'));
