-- Schéma complet de la base (SQLite) : posts, authentification, boutique,
-- suppression logique et profil.
-- Pour une base vide : sqlite3 ecommerce.sqlite < base.sql
-- (ou `php runway migrate`, qui applique les fichiers de migrations/ dans l'ordre).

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

-- Données de test pour les posts.
INSERT INTO posts (title, content, created_at, updated_at) VALUES
    ('Hello Flight', 'Your first post from the skeleton migration.', datetime('now'), datetime('now')),
    ('Build something great', 'Inject SimplePdo, use ActiveRecord, render with Twig.', datetime('now'), datetime('now'));

-- Compte administrateur de test : admin@gmail.com / admin1234 (mot de passe haché avec password_hash).
INSERT INTO user (email, mot_de_passe_hash, role, cree_le)
VALUES ('admin@gmail.com', '$2y$10$pes342LYUmXB8n/oprXL..aBwT7RtXymP1.O3X1//n4KVFH8Gyp7W', 'admin', datetime('now'))
ON CONFLICT (email) DO UPDATE SET role = 'admin', mot_de_passe_hash = excluded.mot_de_passe_hash;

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

-- Données de test
INSERT INTO categorie (id, nom) VALUES
    (1, 'Vêtements'),
    (2, 'Électronique'),
    (3, 'Maison'),
    (4, 'Alimentation');

INSERT INTO produit (categorie_id, nom, description, prix, stock) VALUES
    (1, 'T-shirt coton blanc', 'T-shirt 100 % coton, coupe droite.', 25000, 40),
    (1, 'T-shirt coton noir', 'T-shirt 100 % coton, coupe droite.', 25000, 35),
    (1, 'Jean bleu', 'Jean coupe classique, toile résistante.', 85000, 20),
    (1, 'Chemise en lin', 'Chemise légère pour la saison chaude.', 65000, 15),
    (1, 'Casquette', 'Casquette réglable, visière courbe.', 18000, 50),
    (1, 'Veste imperméable', 'Veste légère qui protège de la pluie.', 120000, 8),
    (1, 'Chaussettes (lot de 3)', 'Chaussettes en coton, tailles 39 à 44.', 12000, 60),
    (1, 'Sandales', 'Sandales en cuir, semelle souple.', 45000, 0),
    (2, 'Écouteurs filaires', 'Écouteurs avec micro, prise jack 3,5 mm.', 15000, 70),
    (2, 'Chargeur USB-C 20 W', 'Charge rapide pour téléphone.', 35000, 45),
    (2, 'Câble USB-C 1 m', 'Câble renforcé, charge et données.', 10000, 100),
    (2, 'Batterie externe 10 000 mAh', 'Deux sorties USB, indicateur de charge.', 75000, 25),
    (2, 'Souris sans fil', 'Souris silencieuse, récepteur USB.', 40000, 30),
    (2, 'Clavier USB', 'Clavier AZERTY, touches silencieuses.', 55000, 12),
    (2, 'Enceinte Bluetooth', 'Enceinte portable, 10 h d''autonomie.', 95000, 10),
    (2, 'Clé USB 64 Go', 'Clé USB 3.0, boîtier métal.', 30000, 0),
    (3, 'Tasse en céramique', 'Tasse 300 ml, passe au lave-vaisselle.', 9000, 80),
    (3, 'Lampe de bureau LED', 'Lampe orientable, trois niveaux de lumière.', 60000, 18),
    (3, 'Coussin', 'Coussin 40 x 40 cm, housse lavable.', 22000, 25),
    (3, 'Serviette de bain', 'Serviette en coton, 70 x 140 cm.', 28000, 30),
    (3, 'Bouilloire électrique', 'Bouilloire 1,7 L, arrêt automatique.', 70000, 9),
    (3, 'Poêle 28 cm', 'Poêle antiadhésive, tous feux.', 50000, 14),
    (3, 'Set de 6 verres', 'Verres 25 cl en verre trempé.', 32000, 20),
    (4, 'Café moulu 250 g', 'Café de Madagascar, torréfaction moyenne.', 15000, 60),
    (4, 'Vanille (5 gousses)', 'Gousses de vanille Bourbon.', 40000, 40),
    (4, 'Miel 500 g', 'Miel naturel.', 20000, 35),
    (4, 'Riz 5 kg', 'Riz blanc, sac de 5 kg.', 22000, 50),
    (4, 'Chocolat noir 100 g', 'Chocolat noir 70 % cacao.', 12000, 45),
    (4, 'Thé vert (50 sachets)', 'Thé vert en sachets.', 14000, 0),
    (4, 'Poivre sauvage 50 g', 'Poivre sauvage (voatsiperifery).', 18000, 22);
