-- SQLite migration: boutique e-commerce (besoins 2 à 6).
-- Dates en UTC 'YYYY-MM-DD HH:MM:SS' (même format que datetime('now')).
-- Prix en Ariary, nombres entiers (pas de virgule, pas d'arrondi).

-- Besoin 2 : deux rôles seulement. Le rôle est lu en base à chaque requête, jamais envoyé par le client.
ALTER TABLE user ADD COLUMN role TEXT NOT NULL DEFAULT 'client' CHECK (role IN ('client', 'admin'));

-- Compte administrateur de test : admin@gmail.com / admin1234 (mot de passe haché avec password_hash).
INSERT INTO user (email, mot_de_passe_hash, role, cree_le)
VALUES ('admin@gmail.com', '$2y$10$pes342LYUmXB8n/oprXL..aBwT7RtXymP1.O3X1//n4KVFH8Gyp7W', 'admin', datetime('now'))
ON CONFLICT (email) DO UPDATE SET role = 'admin', mot_de_passe_hash = excluded.mot_de_passe_hash;
