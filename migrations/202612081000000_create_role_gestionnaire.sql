DROP TABLE IF EXISTS user;

CREATE TABLE user (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT NOT NULL UNIQUE,
    mot_de_passe_hash TEXT NOT NULL,
    cree_le TEXT NOT NULL DEFAULT (datetime('now')),
    role TEXT NOT NULL DEFAULT 'client'
        CHECK (role IN ('client', 'admin', 'gestionnaire')),
    nom TEXT NOT NULL DEFAULT '',
    langue TEXT NOT NULL DEFAULT 'fr'
        CHECK (langue IN ('fr', 'mg', 'en')),
    notifications INTEGER NOT NULL DEFAULT 1
        CHECK (notifications IN (0, 1))
);
