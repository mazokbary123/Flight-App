INSERT INTO user (email, mot_de_passe_hash, role, cree_le)
VALUES ('admin@gmail.com', '$2y$10$pes342LYUmXB8n/oprXL..aBwT7RtXymP1.O3X1//n4KVFH8Gyp7W', 'admin', datetime('now'))
ON CONFLICT (email) DO UPDATE SET role = 'admin', mot_de_passe_hash = excluded.mot_de_passe_hash;