CREATE TABLE user (
    id                 INTEGER PRIMARY KEY AUTOINCREMENT,
    email              TEXT NOT NULL UNIQUE,
    mot_de_passe_hash  TEXT NOT NULL,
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
