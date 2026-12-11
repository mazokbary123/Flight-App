-- seed.sql : données de test, à charger après schema.sql.
-- Comptes de test (mots de passe hachés avec password_hash) :
--   admin@gmail.com        / admin1234    (admin)
--   gestionnaire@gmail.com / gestion1234  (gestionnaire)
--   client@gmail.com       / client1234   (client)

-- Données de test pour les posts.
INSERT INTO posts (title, content, created_at, updated_at) VALUES
    ('Hello Flight', 'Your first post from the skeleton migration.', datetime('now'), datetime('now')),
    ('Build something great', 'Inject SimplePdo, use ActiveRecord, render with Twig.', datetime('now'), datetime('now'));

-- Compte administrateur de test : admin@gmail.com / admin1234 (mot de passe haché avec password_hash).
INSERT INTO user (email, mot_de_passe_hash, role, cree_le)
VALUES ('admin@gmail.com', '$2y$10$pes342LYUmXB8n/oprXL..aBwT7RtXymP1.O3X1//n4KVFH8Gyp7W', 'admin', datetime('now'))
ON CONFLICT (email) DO UPDATE SET role = 'admin', mot_de_passe_hash = excluded.mot_de_passe_hash;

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
    (1, 'Veste imperméable', 'Veste légère qui protège de la pluie.', 120000, 2),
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
    (3, 'Bouilloire électrique', 'Bouilloire 1,7 L, arrêt automatique.', 70000, 4),
    (3, 'Poêle 28 cm', 'Poêle antiadhésive, tous feux.', 50000, 14),
    (3, 'Set de 6 verres', 'Verres 25 cl en verre trempé.', 32000, 20),
    (4, 'Café moulu 250 g', 'Café de Madagascar, torréfaction moyenne.', 15000, 60),
    (4, 'Vanille (5 gousses)', 'Gousses de vanille Bourbon.', 40000, 40),
    (4, 'Miel 500 g', 'Miel naturel.', 20000, 35),
    (4, 'Riz 5 kg', 'Riz blanc, sac de 5 kg.', 22000, 50),
    (4, 'Chocolat noir 100 g', 'Chocolat noir 70 % cacao.', 12000, 45),
    (4, 'Thé vert (50 sachets)', 'Thé vert en sachets.', 14000, 0),
    (4, 'Poivre sauvage 50 g', 'Poivre sauvage (voatsiperifery).', 18000, 22);

-- Autres comptes de test
INSERT INTO user (email, mot_de_passe_hash, role, nom, cree_le) VALUES
    ('gestionnaire@gmail.com', '$2y$10$mfE4/ygS6WaoQuec9LwnGuC0SQzLEitbYrU/Ru4yuEQk9Algc0HPC', 'gestionnaire', 'Gestionnaire', datetime('now')),
    ('client@gmail.com', '$2y$10$SuRJsDnHH/gZHNzN0vFUO.xOdQ0IbTtIpLcWK4jVjl5oD7F8ItuuO', 'client', 'Client test', datetime('now'))
ON CONFLICT (email) DO NOTHING;

-- Quelques commandes du client, pour que le tableau de bord ait des chiffres
-- (la n° 4 attend depuis 5 jours : elle montre l'alerte de retard).
-- Le total est égal à la somme des lignes (prix copié au moment de la commande).
INSERT INTO commande (id, user_id, statut, adresse, total, cree_le) VALUES
    (1, (SELECT id FROM user WHERE email = 'client@gmail.com'), 'livree', 'Lot II A 12, Antananarivo', 59000, datetime('now', '-12 days')),
    (2, (SELECT id FROM user WHERE email = 'client@gmail.com'), 'expediee', 'Lot II A 12, Antananarivo', 75000, datetime('now', '-3 days')),
    (3, (SELECT id FROM user WHERE email = 'client@gmail.com'), 'en_attente', 'Lot II A 12, Antananarivo', 39000, datetime('now')),
    (4, (SELECT id FROM user WHERE email = 'client@gmail.com'), 'en_attente', 'Lot II A 12, Antananarivo', 20000, datetime('now', '-5 days'));

INSERT INTO commande_ligne (commande_id, produit_id, quantite, prix_unitaire) VALUES
    (1, (SELECT id FROM produit WHERE nom = 'T-shirt coton blanc'), 2, 25000),
    (1, (SELECT id FROM produit WHERE nom = 'Tasse en céramique'), 1, 9000),
    (2, (SELECT id FROM produit WHERE nom = 'Batterie externe 10 000 mAh'), 1, 75000),
    (3, (SELECT id FROM produit WHERE nom = 'Café moulu 250 g'), 1, 15000),
    (3, (SELECT id FROM produit WHERE nom = 'Chocolat noir 100 g'), 2, 12000),
    (4, (SELECT id FROM produit WHERE nom = 'Miel 500 g'), 1, 20000);

INSERT INTO commande_historique (commande_id, statut, auteur_id, cree_le) VALUES
    (1, 'en_attente', (SELECT id FROM user WHERE email = 'client@gmail.com'), datetime('now', '-12 days')),
    (1, 'expediee', (SELECT id FROM user WHERE email = 'admin@gmail.com'), datetime('now', '-11 days')),
    (1, 'livree', (SELECT id FROM user WHERE email = 'admin@gmail.com'), datetime('now', '-9 days')),
    (2, 'en_attente', (SELECT id FROM user WHERE email = 'client@gmail.com'), datetime('now', '-3 days')),
    (2, 'expediee', (SELECT id FROM user WHERE email = 'admin@gmail.com'), datetime('now', '-2 days')),
    (3, 'en_attente', (SELECT id FROM user WHERE email = 'client@gmail.com'), datetime('now')),
    (4, 'en_attente', (SELECT id FROM user WHERE email = 'client@gmail.com'), datetime('now', '-5 days'));

-- Comptes de test : adresses déjà vérifiées
UPDATE user SET email_verifie_le = cree_le;

-- Ancien statut de chaque changement (NULL à la création de la commande)
UPDATE commande_historique SET ancien_statut = (
    SELECT avant.statut FROM commande_historique AS avant
    WHERE avant.commande_id = commande_historique.commande_id AND avant.id < commande_historique.id
    ORDER BY avant.id DESC LIMIT 1
);
