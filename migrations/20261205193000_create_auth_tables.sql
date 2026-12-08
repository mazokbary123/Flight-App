-- SQLite migration: authentication tables (besoin 1).
-- All dates are stored as UTC 'YYYY-MM-DD HH:MM:SS' text, same format as datetime('now'),
-- so string comparisons (cree_le > now - 15 min) are correct.
-- No session table: the logged-in user is carried by a signed JWT cookie (App\Utils\Auth).

CREATE TABLE IF NOT EXISTS user (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT NOT NULL UNIQUE,
    mot_de_passe_hash TEXT NOT NULL,
    cree_le TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS tentative_connexion (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT NOT NULL,
    adresse_ip TEXT NOT NULL,
    reussie INTEGER NOT NULL,
    cree_le TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE INDEX IF NOT EXISTS idx_tentative_email_date ON tentative_connexion (email, cree_le);
CREATE INDEX IF NOT EXISTS idx_tentative_ip_date ON tentative_connexion (adresse_ip, cree_le);
