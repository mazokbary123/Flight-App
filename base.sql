CREATE TABLE user (
    id                 INTEGER PRIMARY KEY AUTOINCREMENT,
    email              TEXT NOT NULL UNIQUE,
    mot_de_passe_hash  TEXT NOT NULL,
    role               TEXT NOT NULL DEFAULT 'client' CHECK (role IN ('client', 'admin')),
    cree_le            TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE tentative_connexion (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    email       TEXT NOT NULL,
    adresse_ip  TEXT NOT NULL,
    reussie     INTEGER NOT NULL,
    cree_le     TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX idx_tentative_email_date ON tentative_connexion (email, cree_le);
CREATE INDEX idx_tentative_ip_date ON tentative_connexion (adresse_ip, cree_le);

-- Compte administrateur de test : admin@gmail.com / admin1234 (mot de passe haché avec password_hash).
INSERT INTO user (email, mot_de_passe_hash, role, cree_le)
VALUES ('admin@gmail.com', '$2y$10$pes342LYUmXB8n/oprXL..aBwT7RtXymP1.O3X1//n4KVFH8Gyp7W', 'admin', datetime('now'))
ON CONFLICT (email) DO UPDATE SET role = 'admin', mot_de_passe_hash = excluded.mot_de_passe_hash;
