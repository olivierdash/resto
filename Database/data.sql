INSERT INTO categories (libelle) VALUES ('Entrees'), ('Plats'), ('Boissons');

-- INSERT INTO plats (libelle, idCategorie) VALUES
--     ('Salade', 1),
--     ('Pizza', 2),
--     ('Jus d orange', 3);

-- INSERT INTO historique_plat (idPlat, prix, dateDebut) VALUES
--     (1, 6000, '2026-01-01'),
--     (2, 12000, '2026-01-01'),
--     (3, 3000, '2026-01-01');

-- Fragment 1 : catégories, plats, prix

INSERT OR IGNORE INTO categories (libelle) VALUES
    ('Desserts');

INSERT OR IGNORE INTO plats (libelle, idCategorie) VALUES
    ('Salade composee', (SELECT id FROM categories WHERE libelle = 'Entrees')),
    ('Soupe du jour',   (SELECT id FROM categories WHERE libelle = 'Entrees')),
    ('Poulet roti',     (SELECT id FROM categories WHERE libelle = 'Plats')),
    ('Riz cantonais',   (SELECT id FROM categories WHERE libelle = 'Plats')),
    ('Poisson grille',  (SELECT id FROM categories WHERE libelle = 'Plats')),
    ('Gateau chocolat', (SELECT id FROM categories WHERE libelle = 'Desserts')),
    ('Jus de fruits',   (SELECT id FROM categories WHERE libelle = 'Boissons')),
    ('Eau minerale',    (SELECT id FROM categories WHERE libelle = 'Boissons'));

INSERT INTO historique_plat (idPlat, prix, dateDebut)
SELECT p.id, v.prix, '2026-11-01'
FROM plats p
JOIN (
    SELECT 'Salade composee' AS libelle, 5000 AS prix
    UNION ALL SELECT 'Soupe du jour',   4000
    UNION ALL SELECT 'Poulet roti',    12000
    UNION ALL SELECT 'Riz cantonais',   8000
    UNION ALL SELECT 'Poisson grille', 15000
    UNION ALL SELECT 'Gateau chocolat', 6000
    UNION ALL SELECT 'Jus de fruits',   3000
    UNION ALL SELECT 'Eau minerale',    1500
) v ON v.libelle = p.libelle;