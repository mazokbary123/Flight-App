-- SQLite migration : besoin 9, profil et paramètres.
-- Les préférences sont gardées en base : elles restent après la déconnexion (et sur un autre appareil).

-- Informations personnelles : nom affiché (facultatif)
ALTER TABLE user ADD COLUMN nom TEXT NOT NULL DEFAULT '';

-- Préférences
ALTER TABLE user ADD COLUMN langue TEXT NOT NULL DEFAULT 'fr' CHECK (langue IN ('fr', 'mg', 'en'));
ALTER TABLE user ADD COLUMN notifications INTEGER NOT NULL DEFAULT 1 CHECK (notifications IN (0, 1));
